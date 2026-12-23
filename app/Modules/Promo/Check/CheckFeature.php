<?php

namespace App\Modules\Promo\Check;

use App\Services\ProductSizes;
use App\Services\PromoService;
use App\Services\ShippingService;
use Core\Models\Product;
use Core\Models\PromoCode;
use Core\Services\BaseFeatures;

/**
 * Xem trước mã giảm giá: khách nhập mã ở trang thanh toán và thấy ngay số tiền
 * được giảm, TRƯỚC khi bấm thanh toán.
 *
 * Chỉ kiểm tra và tính, KHÔNG ghi lượt dùng — lượt dùng chỉ được ghi khi đơn
 * thật sự tạo thành công (xem Checkout\Store\StoreFeature). Nếu ghi ở đây thì
 * khách bấm thử mã rồi bỏ giỏ hàng là mất mã oan.
 *
 * Vì không ghi gì nên endpoint này cũng là nơi cần rate-limit nếu về sau muốn
 * chặn dò mã hàng loạt.
 */
class CheckFeature extends BaseFeatures
{
    public function __construct(
        private PromoService $promos,
        private ShippingService $shipping
    ) {}

    public function handle(CheckRequest $request): array
    {
        // Tính tạm tính từ giá trong DB, không tin số tiền client gửi lên
        $subtotal = 0;
        foreach ($request->input('items') as $item) {
            $product = Product::findOrFail($item['product_id']);
            $subtotal += ProductSizes::line($product, $item['size'] ?? null)['unit_price'] * (int) $item['quantity'];
        }

        // Phí ship theo km nếu trang thanh toán gửi kèm địa chỉ; chưa có địa chỉ
        // thì quote() trả phí dự phòng. Kết quả cache nên gọi lại không tốn transaction Vietmap.
        // Tạm tính ≥ mức admin đặt → bảng giá ô tô.
        $ship = $this->shipping->quote(
            $request->input('delivery_place_id'),
            $request->input('delivery_address'),
            $subtotal
        )['fee'];

        /*
         * Khong gui ma -> tra ve uu dai TU DONG (neu co) de trang thanh toan
         * hien truoc so tien duoc giam. Truong hop nay khong duoc ném lỗi: khach
         * chua nhap ma bao gio, bao "ma khong ton tai" la vo ly.
         */
        $code = trim((string) $request->input('code'));

        if ($code === '') {
            $promo = $this->promos->autoFor($request->input('customer_phone'));

            if (! $promo) {
                return ['auto' => true, 'code' => null, 'subtotal' => $subtotal, 'discount' => 0,
                    'shipping' => $ship,
                    'total' => $subtotal + $ship];
            }
        } else {
            $promo = $this->promos->validate($code, $request->input('customer_phone'));
        }

        $discount = $promo->discountFor($subtotal);

        // Cộng phí giao y như Checkout để con số "Tổng" khách xem trước không
        // lệch với số thật lúc bấm thanh toán.
        $shipping = $ship;

        return [
            // auto = he thong tu ap, khach khong phai go gi
            'auto' => $code === '',
            'code' => $promo->code,
            // Muc giam de FE noi thang "duoc giam 20%" thay vi chi hien so tien
            'discount_type' => $promo->discount_type,
            'discount_value' => (float) $promo->discount_value,
            // Mã riêng (PromoCode) không có tiêu đề như thẻ ưu đãi ở trang chủ,
            // nên tự dựng một dòng mô tả để khách vẫn thấy mình được giảm gì.
            'title' => $promo instanceof PromoCode ? $this->describe($promo) : PromoService::tieuDe($promo),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'total' => max(2000, $subtotal - $discount) + $shipping,
        ];
    }

    private function describe(PromoCode $promoCode): string
    {
        return $promoCode->discount_type === PromoCode::TYPE_FIXED
            ? __('Giảm :value', ['value' => number_format((float) $promoCode->discount_value, 0, ',', '.').'₫'])
            : __('Giảm :value', ['value' => rtrim(rtrim(number_format((float) $promoCode->discount_value, 2, '.', ''), '0'), '.').'%']);
    }
}
