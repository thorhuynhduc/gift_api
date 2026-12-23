<?php

namespace App\Modules\Checkout\Store;

use App\Enums\ExceptionCode;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessException;
use App\Services\PayOSService;
use App\Services\PayPalService;
use App\Services\ProductSizes;
use App\Services\ProductVisibilityService;
use App\Services\PromoService;
use App\Services\ShippingService;
use Core\Helpers\DateHelper;
use Core\Models\Order;
use Core\Models\Product;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class StoreFeature extends BaseFeatures
{
    /** Đơn phải lớn hơn mức này (đồng) mới được đặt cọc thay vì trả đủ. */
    public const DEPOSIT_MIN_TOTAL = 500_000;

    /** Tỉ lệ cọc — cố định, khách không tự nhập được. */
    public const DEPOSIT_RATE = 0.5;

    public function __construct(
        private PayOSService $payOS,
        private PromoService $promos,
        private ShippingService $shipping
    ) {}

    public function handle(StoreRequest $request): array
    {
        $payPal = $request->input('payment_method') === PayPalService::METHOD;

        throw_if(
            $payPal && ! PayPalService::configured(),
            BusinessException::class,
            __('PayPal hiện không khả dụng, vui lòng chọn cách thanh toán khác.'),
            ExceptionCode::BAD_REQUEST
        );

        // Đo km TRƯỚC transaction: gọi Vietmap mất tới vài giây, không nên giữ
        // transaction (và khoá dòng promo) trong lúc chờ mạng.
        // Tạm tính (giá DB) quyết định xe máy hay ô tô — đơn lớn giao bằng ô tô.
        $ship = $this->shipping->quote(
            $request->input('delivery_place_id'),
            $request->input('delivery_address'),
            ShippingService::cartSubtotal((array) $request->input('items'))
        );

        return DB::transaction(function () use ($request, $payPal, $ship) {
            $subtotal = 0;
            $itemsData = [];

            $anSanPhamChuaBan = ProductVisibilityService::mustFilter();

            foreach ($request->input('items') as $item) {
                $product = Product::findOrFail($item['product_id']);

                // Giỏ hàng nằm ở localStorage nên sống rất lâu: khách có thể còn
                // giữ sản phẩm đã bị ẩn từ nhiều ngày trước và đặt đúng cái giá
                // đang sai. Chặn ngay tại đây thay vì để đơn lọt vào rồi xử lý tay.
                throw_if(
                    $anSanPhamChuaBan && ! $product->is_sellable,
                    BusinessException::class,
                    __('Sản phẩm ":name" hiện chưa được mở bán, vui lòng bỏ khỏi giỏ hàng.', ['name' => $product->tr('name')]),
                    ExceptionCode::BAD_REQUEST
                );

                // Giá bán: cộng bậc nếu admin đang bật tăng giá (PriceRaise); mẫu có
                // bảng size thì theo size khách chọn (ném lỗi nếu chưa chọn / size đã xoá)
                $line = ProductSizes::line($product, $item['size'] ?? null);
                $unitPrice = $line['unit_price'];
                $lineTotal = $unitPrice * $item['quantity'];
                $subtotal += $lineTotal;

                $itemsData[] = [
                    'product_id' => $product->id,
                    'name' => $line['label'],
                    'size' => $line['size'],
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineTotal,
                ];
            }

            // Giảm giá CHỈ khi khách nhập đúng mã còn dùng được. Trước đây mọi đơn
            // online đều tự động được 20% — nay bỏ, theo yêu cầu nghiệp vụ.
            // validate() ném BusinessException nếu mã sai/đã dùng/không phải khách
            // mua lần đầu; lỗi thoát ra khỏi transaction nên không tạo đơn mồ côi.
            $promo = null;
            $discount = 0;
            $code = trim((string) $request->input('promo_code'));

            if ($code !== '') {
                $promo = $this->promos->validate($code, $request->input('customer_phone'));
            } else {
                // Không gõ mã thì thử ưu đãi tự động theo số điện thoại.
                // autoFor() không ném lỗi: không đủ điều kiện thì chỉ là không giảm.
                $promo = $this->promos->autoFor($request->input('customer_phone'));
            }

            if ($promo) {
                $discount = $promo->discountFor($subtotal);
            }

            // Phí giao cộng SAU sàn 2.000₫: sàn đó bảo vệ tiền hoa không về 0 khi
            // mã giảm quá tay, còn phí giao là khoản thu riêng, luôn phải thu đủ.
            // Phí theo km, server tự đo lại — không tin con số FE gửi lên.
            $shipping = $ship['fee'];
            $total = max(2000, $subtotal - $discount) + $shipping;

            // Đặt cọc: chỉ đơn trên DEPOSIT_MIN_TOTAL mới được, và luôn đúng
            // DEPOSIT_RATE của tổng đơn — khách không nhập số tuỳ ý.
            // Ngưỡng xét trên TỔNG PHẢI TRẢ (đã trừ giảm giá), tức đúng con số
            // "Tổng thanh toán" khách nhìn thấy trên màn hình.
            $deposit = 0;
            if ($request->input('payment_mode') === 'deposit') {
                throw_if(
                    $total <= self::DEPOSIT_MIN_TOTAL,
                    BusinessException::class,
                    __('Chỉ đơn trên :min₫ mới được đặt cọc. Đơn của bạn là :total₫, vui lòng thanh toán đủ.', [
                        'min' => number_format(self::DEPOSIT_MIN_TOTAL, 0, ',', '.'),
                        'total' => number_format($total, 0, ',', '.'),
                    ]),
                    ExceptionCode::DEPOSIT_NOT_ALLOWED
                );

                $deposit = (int) round($total * self::DEPOSIT_RATE);
            }

            // Số tiền đưa sang PayOS: cọc thì chỉ thu phần cọc, còn lại thu sau.
            $amountToCharge = $deposit > 0 ? $deposit : $total;

            $order = Order::create([
                // Đơn đặt từ website TRƯỚC ĐÂY không có uuid, nên khách không có
                // link theo dõi và admin cũng không copy được link gửi cho khách
                // (nút chỉ hiện khi có uuid). Chỉ đơn tạo ở admin mới có.
                'uuid' => (string) Uuid::uuid4(),
                'customer_name' => $request->input('customer_name'),
                'customer_phone' => $request->input('customer_phone'),
                'delivery_address' => $request->input('delivery_address'),
                'delivery_place_id' => $request->input('delivery_place_id') ?: null,
                // null = không đo được km, đơn đang thu phí dự phòng → admin kiểm tra
                'delivery_distance_km' => $ship['distance_km'],
                'delivery_time' => DateHelper::parseVnInput($request->input('delivery_time')),
                'card_message' => $request->input('card_message'),
                'total_amount' => $total,
                // Số tiền cọc đã CHỐT ở đây, nhưng chỉ coi là đã nhận khi PayOS
                // báo thanh toán thành công (webhook đổi payment_status).
                'deposit_amount' => $deposit,
                // Tách riêng để admin đối soát được tiền hoa và tiền ship.
                'shipping_fee' => $shipping,
                // CHƯA phải đơn thật: khách còn phải qua màn PayOS. Chỉ khi tiền
                // về (PaymentReconciler::markPaid) mới đẩy sang 'new' và hiện ở
                // admin. Trước đây tạo thẳng 'new' nên khách bấm "Huỷ" ở PayOS
                // là shop vẫn có đơn ma, nhân viên gọi điện xác nhận hụt.
                'order_status' => OrderStatus::PENDING_PAYMENT,
                'payment_status' => 'unpaid',
                'created_by' => 'Website',
            ]);

            foreach ($itemsData as $d) {
                $order->orderItems()->create([
                    'product_id' => $d['product_id'],
                    'size' => $d['size'],
                    'quantity' => $d['quantity'],
                    'unit_price' => $d['unit_price'],
                    'subtotal' => $d['subtotal'],
                ]);
            }

            // Ghi nhận lượt dùng mã trong CÙNG transaction với đơn: nếu tạo đơn
            // hỏng thì lượt dùng cũng bị rollback, khách không mất mã oan.
            if ($promo) {
                $this->promos->redeem(
                    $promo,
                    $request->input('customer_phone'),
                    $discount,
                    $order->id
                );
            }

            if ($payPal) {
                return $this->taoThanhToanPayPal($order, $amountToCharge, $shipping, $deposit);
            }

            // Tạo link PayOS — nếu lỗi (thiếu cấu hình...) thì rollback, không tạo đơn mồ côi
            $payment = $this->payOS->createPaymentLink([
                // Mã riêng cho PayOS, KHÔNG dùng $order->id — xem PayOSService::newOrderCode()
                'order_code' => $this->payOS->newOrderCode(),
                // Cọc thì chỉ thu phần cọc, KHÔNG thu cả tổng đơn
                'amount' => $amountToCharge,
                'description' => 'HDN '.$order->id,
                'items' => array_map(fn ($d) => [
                    'name' => mb_substr($d['name'], 0, 50),
                    'quantity' => $d['quantity'],
                    'price' => $d['unit_price'],
                ], $itemsData),
            ]);

            DB::table('payments')->updateOrInsert(
                ['order_id' => $order->id],
                [
                    'order_code' => $payment['orderCode'],
                    'amount' => $amountToCharge,
                    'status' => 'PENDING',
                    'checkout_url' => $payment['checkoutUrl'],
                    'qr_code' => $payment['qrCode'],
                    'expired_at' => $payment['expiredAt'] ?? null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );

            return [
                'order_id' => $order->id,
                // Khách giữ uuid này trên máy để mở lại đơn sau khi từ PayOS về.
                // KHÔNG tra được uuid từ order_code: order_code là mốc thời gian,
                // đoán được, tra ra uuid là lộ tên/số điện thoại/địa chỉ khách.
                'order_uuid' => $order->uuid,
                'order_code' => $payment['orderCode'],
                'checkout_url' => $payment['checkoutUrl'],
                'qr_code' => $payment['qrCode'],
                'total' => (int) $order->total_amount,
                'shipping' => $shipping,                      // phí giao theo km
                'distance_km' => $ship['distance_km'],          // null = thu phí dự phòng
                'deposit' => $deposit,                       // 0 = trả đủ
                'amount_due' => $amountToCharge,                // số thật sự thanh toán lần này
                'remaining' => (int) $order->total_amount - $deposit,
            ];
        });
    }

    /**
     * PayPal: CHỐT số USD ngay lúc tạo đơn (tỷ giá usd_rate + phí PayPal để shop hoà vốn),
     * nút PayPal ở trang đơn hàng chỉ dùng lại số này. Đơn vẫn ở `pending_payment`
     * tới khi server capture thành công (PayPalFeature → PaymentReconciler::markPaid).
     */
    private function taoThanhToanPayPal(Order $order, int $amountToCharge, int $shipping, int $deposit): array
    {
        $orderCode = $this->payOS->newOrderCode();
        $gia = PayPalService::quote($amountToCharge);

        DB::table('payments')->updateOrInsert(
            ['order_id' => $order->id],
            [
                'order_code' => $orderCode,
                'method' => PayPalService::METHOD,
                'amount' => $amountToCharge,
                'charged_currency' => PayPalService::CURRENCY,
                'charged_amount' => $gia['total'],
                'charged_fee' => $gia['fee'],
                'status' => 'PENDING',
                'checkout_url' => null,
                'qr_code' => null,
                // Quá hạn mà chưa trả → orders:expire-pending nhả mã giảm giá
                'expired_at' => now()->addHours(max(1, (int) config('paypal.hold_hours', 6)))->getTimestamp(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        return [
            'order_id' => $order->id,
            'order_uuid' => $order->uuid,
            'order_code' => $orderCode,
            'payment_method' => PayPalService::METHOD,
            'checkout_url' => null,
            'qr_code' => null,
            'total' => (int) $order->total_amount,
            'shipping' => $shipping,
            'deposit' => $deposit,
            'amount_due' => $amountToCharge,
            'amount_usd' => number_format($gia['total'], 2, '.', ''),
            'base_usd' => number_format($gia['base'], 2, '.', ''),
            'fee_usd' => number_format($gia['fee'], 2, '.', ''),
            'remaining' => (int) $order->total_amount - $deposit,
        ];
    }
}
