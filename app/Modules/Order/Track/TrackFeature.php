<?php

namespace App\Modules\Order\Track;

use App\Enums\OrderStatus;
use App\Services\ManualPayment;
use App\Services\PayPalService;
use Core\Helpers\DateHelper;
use Core\Models\Order;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class TrackFeature extends BaseFeatures
{
    public function handle(TrackRequest $request, string $uuid): array
    {
        $order = Order::query()
            ->with([
                'orderItems.product.images',
                'orderItems.image',
                'images',
                'promoRedemption',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return [
            'id' => $order->id,
            'customer_name' => $order->customer_name,
            /*
             * Shop gửi chính link này cho thợ làm hoa (luồng /tho/{token} chưa
             * dùng), nên trang phải đủ thứ để thợ chuẩn bị + giao: SĐT để gọi
             * người nhận, ghi chú, ảnh mẫu cỡ lớn. KHÔNG trả công thức hoa
             * (thành phần) — chủ shop không muốn khách thấy. Link chỉ mở
             * được khi có UUID v4 của đơn, và SĐT là của chính khách.
             */
            'customer_phone' => $order->customer_phone,
            'delivery_address' => $order->delivery_address,
            'delivery_time' => $order->delivery_time,
            'delivery_time_vn' => $order->delivery_time
                ? DateHelper::toVn($order->delivery_time)->format('Y-m-d H:i')
                : null,
            // Ghi chú của shop — với đơn admin lên tay thường là yêu cầu cách cắm,
            // nội dung thiệp, chỉ đường. Khách xem link cũng thấy dòng này.
            'note' => $order->note,
            'order_status' => $order->order_status,
            'payment_status' => $order->payment_status,
            'total_amount' => $order->total_amount,
            'deposit_amount' => $order->deposit_amount,
            'paid_amount' => $order->paid_amount,
            'remaining_amount' => $order->remaining_amount,
            'bouquet_quantity' => $order->bouquet_quantity,
            'card_message' => $order->card_message,
            'created_at' => $order->created_at,
            'payment' => $this->thanhToan($order),
            'images' => $order->images->map(fn ($img) => [
                'id' => $img->id,
                'url' => $img->url,
                'url_thumbnail' => $img->url_thumbnail,
                'url_medium' => $img->url_medium ?: $img->url,
            ]),
            'items' => $order->orderItems->map(fn ($item) => [
                'id' => $item->id,
                'name' => $item->product->name ?? $item->name,
                // Size đã chọn lúc đặt {key, name, dimension, extra_price} hoặc null
                'size' => $item->size,
                'quantity' => $item->quantity,
                'image' => $item->product?->images?->first()?->url_thumbnail
                    ?? $item->image?->url_thumbnail,
                // Toàn bộ ảnh mẫu (bỏ video) để thợ nhìn nhiều góc mà cắm cho giống.
                'images' => $this->anhCuaDong($item),
            ]),
        ];
    }

    /**
     * Ảnh của một dòng đơn: mẫu có sẵn → mọi ảnh sản phẩm (bỏ video);
     * đơn custom → ảnh mẫu nhân viên upload cho dòng đó. Giống
     * FloristOrder\Detail\DetailFeature::anhCuaDong().
     */
    private function anhCuaDong($item): array
    {
        $anh = ($item->product?->images ?? collect())
            ->filter(fn ($img) => ! $img->is_video)
            ->map(fn ($img) => [
                'medium' => $img->url_medium ?: $img->url,
                'full' => $img->url,
            ])
            ->values()
            ->all();

        if (! $anh && $item->image) {
            $anh = [[
                'medium' => $item->image->url_medium ?: $item->image->url,
                'full' => $item->image->url,
            ]];
        }

        return $anh;
    }

    /**
     * Thanh toán của đơn. Với chuyển khoản thủ công đang chờ (khách chưa chuyển
     * hoặc admin chưa xác nhận) thì kèm thông tin thẻ để khách chuyển tiền —
     * số thẻ CHỈ lộ ra ở đây, cho người có link đơn (UUID không đoán được).
     */
    private function thanhToan(Order $order): ?array
    {
        $p = DB::table('payments')->where('order_id', $order->id)->first();

        if (! $p) {
            return null;
        }

        $dangCho = $p->method === ManualPayment::METHOD
            && $order->order_status === OrderStatus::PENDING_PAYMENT
            && in_array($p->status, ['PENDING', ManualPayment::STATUS_REVIEW], true);

        return [
            'method' => $p->method,
            'status' => $p->status,
            'order_code' => (string) $p->order_code,
            'amount' => (int) $p->amount,
            'proof_uploaded_at' => $p->proof_uploaded_at,
            'expires_at' => $p->expired_at ? date(DATE_ATOM, (int) $p->expired_at) : null,
            'instructions' => $dangCho ? ManualPayment::instructions() : null,
            // PayPal đang chờ: số USD đã chốt + Client ID (công khai) để nạp nút PayPal
            'paypal' => $p->method === PayPalService::METHOD
                && $order->order_status === OrderStatus::PENDING_PAYMENT
                && $p->status === 'PENDING'
                && PayPalService::configured()
                ? [
                    'client_id' => (string) config('paypal.client_id'),
                    'currency' => PayPalService::CURRENCY,
                    'amount' => number_format((float) $p->charged_amount, 2, '.', ''),
                    // Tách cho khách thấy: giá đơn quy USD + phí PayPal = tổng
                    'fee' => number_format((float) $p->charged_fee, 2, '.', ''),
                    'base' => number_format((float) $p->charged_amount - (float) $p->charged_fee, 2, '.', ''),
                ]
                : null,
        ];
    }
}
