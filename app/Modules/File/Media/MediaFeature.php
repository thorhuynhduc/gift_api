<?php

namespace App\Modules\File\Media;

use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class MediaFeature extends BaseFeatures
{
    /** Đuôi video được phục vụ. Phải khớp với UploadFeature::VIDEO_EXTENSIONS. */
    private const VIDEO_EXT = ['mp4', 'webm', 'mov', 'm4v'];

    public function handle(string $path, Request $request): Response
    {
        // Chỉ serve file upload công khai (og:image, JSON-LD cần URL không hết hạn)
        if (! preg_match('#^(tmp|tmp-thumbnail|tmp-medium)/[a-z_-]+/[A-Za-z0-9._-]+\.(jpe?g|png|webp|gif|heic|mp4|webm|mov|m4v)$#i', $path)) {
            abort(404);
        }

        if (! Storage::exists($path)) {
            abort(404);
        }

        $duoi = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (in_array($duoi, self::VIDEO_EXT, true)) {
            return $this->traVideo($path, $duoi, $request);
        }

        return Storage::response($path, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }

    /**
     * Video phải trả được từng đoạn (HTTP Range), nếu không thì thanh tua không
     * kéo được và trình duyệt tải lại cả file mỗi lần khách nhảy tới giữa clip.
     *
     * `Storage::response()` trả StreamedResponse không hỗ trợ Range, nên ở đây
     * dùng BinaryFileResponse trên đường dẫn thật rồi gọi `prepare()` — Symfony
     * tự cắt đoạn và trả 206 Partial Content.
     */
    private function traVideo(string $path, string $duoi, Request $request): Response
    {
        $duongDan = Storage::path($path);

        // Đĩa không phải local (S3...) thì không có đường dẫn thật để đọc từng
        // đoạn — quay về stream cả file, thà không tua được còn hơn hỏng.
        if (! is_file($duongDan)) {
            return Storage::response($path, null, [
                'Content-Type' => $this->kieuNoiDung($duoi),
                'Cache-Control' => 'public, max-age=31536000, immutable',
            ]);
        }

        $response = new BinaryFileResponse($duongDan, 200, [
            'Content-Type' => $this->kieuNoiDung($duoi),
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);

        // Tên file là chuỗi ngẫu nhiên, không cần gợi ý tải về — để inline cho
        // trình duyệt phát thẳng.
        $response->setContentDisposition('inline');
        $response->prepare($request);

        return $response;
    }

    private function kieuNoiDung(string $duoi): string
    {
        return [
            'mp4' => 'video/mp4',
            'm4v' => 'video/mp4',
            'webm' => 'video/webm',
            'mov' => 'video/quicktime',
        ][$duoi] ?? 'application/octet-stream';
    }
}
