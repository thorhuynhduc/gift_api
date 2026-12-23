<?php

namespace App\Services;

use Core\Models\Order;
use Core\Models\OrderItem;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;

/**
 * Ảnh các mẫu trong một đơn để gửi kèm tin Telegram (báo nhóm shop + mời thợ).
 *
 * Mỗi dòng đơn một ảnh: ảnh mẫu khách tải lên cho bó tự thiết kế (đơn admin),
 * không có thì ảnh đầu tiên (không phải video) của sản phẩm. Dòng không có ảnh
 * nào thì bỏ qua — tin chữ vẫn đi. Đọc file từ disk rồi đổi sang JPEG ≤1280px
 * vì Telegram giới hạn dung lượng/kiểu ảnh tải lên.
 */
class OrderPhotos
{
    /** @return list<array{jpeg: string, caption: string}> tối đa 10 (giới hạn album Telegram) */
    public function forOrder(Order $order): array
    {
        $order->loadMissing(['orderItems.image', 'orderItems.product.images']);
        $out = [];

        foreach ($order->orderItems as $stt => $item) {
            if (count($out) >= 10) {
                break;
            }

            $path = $this->duongDan($item);
            $jpeg = $path ? $this->jpeg($path) : null;

            if ($jpeg !== null) {
                $out[] = ['jpeg' => $jpeg, 'caption' => ($stt + 1).'. '.$this->ten($item).' × '.$item->quantity];
            }
        }

        return $out;
    }

    private function duongDan(OrderItem $item): ?string
    {
        if ($item->image) {
            return $item->image->path_medium ?: $item->image->path;
        }

        $anh = $item->product?->images->firstWhere('is_video', 0);

        return $anh ? ($anh->path_medium ?: $anh->path) : null;
    }

    /** Chú thích ảnh là chữ thường (không parse HTML) nên không cần escape. */
    private function ten(OrderItem $item): string
    {
        $size = is_array($item->size) ? ($item->size['name'] ?? null) : null;
        $ten = $item->product?->name ?? $item->name ?? 'Mẫu tự thiết kế';

        return $size && ! str_contains($ten, 'Size') ? $ten.' – Size '.$size : $ten;
    }

    private function jpeg(string $path): ?string
    {
        try {
            $file = Storage::get($path);

            return $file === null ? null : (string) (new ImageManager(new Driver))->read($file)
                ->scaleDown(width: 1280, height: 1280)
                ->toJpeg(80);
        } catch (\Throwable $e) {
            Log::warning('OrderPhotos: khong doc duoc anh', ['path' => $path, 'e' => $e->getMessage()]);

            return null;
        }
    }
}
