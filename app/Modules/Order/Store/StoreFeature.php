<?php

namespace App\Modules\Order\Store;

use App\Jobs\InviteFloristsJob;
use App\Jobs\NotifyNewOrderJob;
use App\Services\PriceRaise;
use App\Services\PromoService;
use Core\Helpers\DateHelper;
use Core\Models\Ingredient;
use Core\Models\Order;
use Core\Models\OrderImage;
use Core\Models\OrderItemImage;
use Core\Models\Product;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class StoreFeature extends BaseFeatures
{
    public function __construct(private PromoService $promos) {}

    public function handle(StoreRequest $request): Order
    {
        return DB::transaction(function () use ($request) {
            $totalAmount = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                $productId = $item['product_id'] ?? null;

                if ($productId) {
                    $product = Product::findOrFail($productId);
                    $unitPrice = PriceRaise::apply($product->price);
                    $name = null;
                } else {
                    $unitPrice = $item['unit_price'];
                    $name = trim($item['name']);
                }

                $subtotal = $unitPrice * $item['quantity'];
                $totalAmount += $subtotal;

                $itemsData[] = [
                    'product_id' => $productId,
                    'name' => $name,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'image' => $item['image'] ?? null,
                ];

                // Loại hoa mới trong công thức phối bó custom → tự tạo để lần sau gợi ý trong dropdown
                foreach ($item['bouquet'] ?? [] as $b) {
                    Ingredient::firstOrCreate(
                        ['name' => trim($b['name'])],
                        ['uuid' => (string) Uuid::uuid4(), 'unit' => $b['unit'] ?? 'bông', 'status' => 'active']
                    );
                }
            }

            /*
             * Mã giảm giá cho đơn lên tay ở admin.
             *
             * Khách đặt gấp thì nhân viên làm đơn hộ, mà trước đây màn này không
             * có chỗ nhập mã — nhân viên phải ghi "giảm 20%" vào ghi chú rồi tự
             * tính, nên `total_amount` không khớp số tiền thực thu và lượt dùng
             * mã cũng không được ghi nhận.
             *
             * Dùng đúng PromoService như bên website: cùng luật kiểm tra (mã còn
             * hiệu lực, mỗi số điện thoại một lần, chỉ dành cho khách mua lần
             * đầu...). Mã sai thì ném BusinessException, thoát khỏi transaction
             * nên không tạo đơn mồ côi.
             *
             * KHÁC website ở chỗ: đơn admin KHÔNG tự áp thẻ `auto_apply`. Nhân
             * viên lên đơn là đã chốt giá với khách qua điện thoại/Zalo rồi, hệ
             * thống tự trừ thêm 20% làm tổng đơn lệch với số tiền thực thu. Muốn
             * giảm thì gõ mã vào ô "Mã giảm giá" — giảm bao nhiêu là do người
             * lên đơn quyết, không phải hệ thống đoán theo số điện thoại.
             */
            $promo = null;
            $discount = 0;
            $code = trim((string) $request->input('promo_code'));

            if ($code !== '') {
                $promo = $this->promos->validate($code, $request->input('customer_phone'));
            }

            if ($promo) {
                $discount = $promo->discountFor((int) $totalAmount);
                $totalAmount = max(2000, (int) $totalAmount - $discount);
            }

            // Phí giao do nhân viên báo khách (đơn admin không đo km như website).
            // Cộng SAU mã giảm giá: mã chỉ giảm tiền hoa, không giảm phí ship.
            $shippingFee = max(0, (int) $request->input('shipping_fee', 0));
            $totalAmount += $shippingFee;

            $depositAmount = min((float) ($request->input('deposit_amount') ?? 0), $totalAmount);

            $paymentStatus = $request->input('payment_status');
            if (empty($paymentStatus)) {
                $paymentStatus = $depositAmount <= 0 ? 'unpaid' : ($depositAmount >= $totalAmount ? 'paid' : 'prepaid');
            }

            $order = Order::create([
                'uuid' => (string) Uuid::uuid4(),
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'delivery_address' => $request->delivery_address,
                'delivery_time' => DateHelper::parseVnInput($request->delivery_time),
                'total_amount' => $totalAmount,
                'deposit_amount' => $depositAmount,
                'shipping_fee' => $shippingFee,
                'order_status' => 'new',
                'payment_status' => $paymentStatus,
                'created_by' => 'Admin',
                'note' => $request->input('note'),
                'card_message' => $request->input('card_message'),
            ]);

            foreach ($itemsData as $itemData) {
                $image = $itemData['image'];
                unset($itemData['image']);

                $orderItem = $order->orderItems()->create($itemData);

                if ($image) {
                    OrderItemImage::where('uuid', $image)->update(['order_item_id' => $orderItem->id]);
                }
            }

            foreach ($request->input('images', []) as $uuid) {
                OrderImage::where('uuid', $uuid)->update(['order_id' => $order->id]);
            }

            // Ghi lien trong transaction: don hong thi luot dung cung bi huy theo,
            // khach khong mat ma oan.
            if ($promo) {
                $this->promos->redeem($promo, $request->input('customer_phone'), $discount, $order->id);
            }

            // Mời thợ ngay khi tạo, khác với đơn website (chỉ mời sau khi tiền
            // về): đơn ở admin là nhân viên đã chốt với khách qua điện thoại rồi,
            // không có chuyện đơn ma. afterCommit để job không đọc phải đơn còn
            // trong transaction chưa commit.
            InviteFloristsJob::dispatch((int) $order->id)->afterCommit();
            // Báo nhóm shop kèm ảnh mẫu — chạy cả khi đang tắt tự động mời thợ
            NotifyNewOrderJob::dispatch((int) $order->id)->afterCommit();

            return $order->load('orderItems.product.images', 'orderItems.image', 'images', 'promoRedemption');
        });
    }
}
