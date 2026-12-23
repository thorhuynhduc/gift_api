<?php

namespace App\Services;

use Core\Helpers\DateHelper;
use Core\Models\Order;

/**
 * Thông tin đơn cho THỢ xem — dùng chung cho trang mời nhận đơn
 * (FloristOrder/Detail, /tho/<token>) và link xem đơn chung (FloristOrder/View,
 * /don-tho/<token>). KHÔNG có tiền, thanh toán, tình trạng: chỗ nào cần thì tự
 * thêm (trang mời nhận đơn thêm tổng tiền + tình trạng).
 */
class FloristOrderView
{
    /** Quan hệ cần nạp trước khi gọi `thongTin()`. */
    public const WITH = [
        'orderItems.product:id,name,price',
        'orderItems.product.images',
        'orderItems.product.ingredients:id,name,unit',
        // Đơn custom (product_id NULL) không có sản phẩm nên không có ảnh mẫu
        // — ảnh nằm ở order_item_images (ảnh mẫu của từng dòng) và
        // order_images (ảnh khách gửi kèm cả đơn). Thiếu hai cái này là thợ
        // làm đơn custom mà không có gì để nhìn.
        'orderItems.image',
        'images',
    ];

    public function thongTin(Order $order): array
    {
        $order->loadMissing(self::WITH);

        return [
            'id' => $order->id,
            // Trả kèm bản đã đổi sang giờ VN: thợ mở link trên điện thoại,
            // không nên bắt client tự đoán timezone của chuỗi UTC.
            'delivery_time' => $order->delivery_time,
            'delivery_time_vn' => $order->delivery_time
                ? DateHelper::toVn($order->delivery_time)->format('Y-m-d H:i')
                : null,
            'delivery_address' => $order->delivery_address,
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->customer_phone,
            'card_message' => $order->card_message,
            'note' => $order->note,
            'bouquet_quantity' => $order->bouquet_quantity,
            // Ảnh khách gửi kèm cả đơn (tối đa 6) — thường là mẫu khách muốn
            // copy hoặc ảnh khung cảnh nơi đặt hoa.
            'images' => $order->images->map(fn ($img) => [
                'thumb' => $img->url_medium ?: $img->url,
                'full' => $img->url,
            ])->values(),
            'items' => $order->orderItems->map(fn ($item) => [
                'name' => $item->product->name ?? $item->name ?? 'Mẫu tự thiết kế',
                // Size khách chọn (cây thông/tùng…) — thợ cần để làm đúng cỡ
                'size' => $item->size ? ['name' => $item->size['name'] ?? null, 'dimension' => $item->size['dimension'] ?? null] : null,
                'quantity' => $item->quantity,
                // TẤT CẢ ảnh, không phải một ảnh: thợ cần nhìn mẫu từ nhiều
                // góc để cắm cho giống. Bỏ video vì trang thợ không phát video
                // và video không có url_thumbnail (server không có ffmpeg).
                'images' => $this->anhCuaDong($item),
                // Công thức hoa — đúng thứ thợ cần để chuẩn bị nguyên liệu.
                'ingredients' => $item->product?->ingredients?->map(fn ($ing) => [
                    'name' => $ing->name,
                    'unit' => $ing->unit,
                    'quantity' => $ing->pivot->quantity ?? null,
                ])->values() ?? [],
            ])->values(),
        ];
    }

    /**
     * Ảnh của một dòng đơn, ưu tiên theo nguồn có thật:
     *   - mẫu có sẵn  → toàn bộ ProductImage (bỏ video)
     *   - đơn custom  → ảnh mẫu do nhân viên upload cho dòng đó (OrderItemImage)
     *
     * Trả cặp thumb/full: thumb dùng cho lưới, full dùng khi thợ bấm phóng to.
     * url_medium có thể rỗng với ảnh cũ nên luôn có fallback về url gốc.
     */
    private function anhCuaDong($item): array
    {
        $anh = ($item->product?->images ?? collect())
            ->filter(fn ($img) => ! $img->is_video)
            ->map(fn ($img) => [
                'thumb' => $img->url_medium ?: $img->url,
                'full' => $img->url,
            ])
            ->values()
            ->all();

        if ($anh) {
            return $anh;
        }

        if ($item->image) {
            return [[
                'thumb' => $item->image->url_medium ?: $item->image->url,
                'full' => $item->image->url,
            ]];
        }

        return [];
    }
}
