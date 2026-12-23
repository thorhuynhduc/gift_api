<?php

namespace App\Modules\File\Upload;

use Core\Models\BlogImage;
use Core\Models\CategoryImage;
use Core\Models\ContactImage;
use Core\Models\Feedback;
use Core\Models\IngredientImage;
use Core\Models\OrderImage;
use Core\Models\OrderItemImage;
use Core\Models\ProductImage;
use Core\Models\UserImage;
use Core\Models\WorkshopImage;
use Core\Services\BaseFeatures;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;
use Maestroerror\HeicToJpg;
use Ramsey\Uuid\Uuid;

class UploadFeature extends BaseFeatures
{
    /** Đuôi video được nhận. Phải khớp với regex ở MediaFeature. */
    public const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov', 'm4v'];

    /**
     * File này là video chứ không phải ảnh?
     *
     * Xét cả mime lẫn đuôi: iPhone gửi .mov có mime `video/quicktime`, còn vài
     * trình duyệt lại gửi mime rỗng nên đuôi là chốt chặn thứ hai.
     */
    public static function laVideo($file): bool
    {
        $mime = (string) $file->getMimeType();

        if (str_starts_with($mime, 'video/')) {
            return true;
        }

        return in_array(strtolower($file->getClientOriginalExtension()), self::VIDEO_EXTENSIONS, true);
    }

    public function handle(UploadRequest $request): Collection
    {
        $for = $request->input('for');

        if (empty($for)) {
            return collect([]);
        }

        $keys = collect($request->file('files'))->map(function ($filename) use ($for) {
            $uuid = (string) Uuid::uuid4();
            $key = "tmp/{$for}/";
            $keyThumbnail = "tmp-thumbnail/{$for}/";
            $keyMedium = "tmp-medium/{$for}/";

            // Ảnh sản phẩm: card rộng tối đa ~650px thật trên điện thoại → 720px
            // WebP q65 (~60 KB) là đủ nét. Chỗ khác (feedback là ảnh chụp tin
            // nhắn, chữ nhỏ) giữ 800px q75 cho đọc được chữ.
            [$rongMedium, $chatLuongMedium] = $for === 'product' ? [720, 65] : [800, 75];

            // Video đi đường riêng: Intervention Image không đọc được file video,
            // đưa vào là hỏng cả request. Lưu nguyên, không sinh thumbnail/medium
            // (máy chủ không có ffmpeg) — trình duyệt tự lấy khung hình đầu làm ảnh bìa.
            // Chỉ sản phẩm mới nhận video; chỗ khác (danh mục, blog, avatar...)
            // không có cột is_video nên vẫn xử lý như ảnh.
            if ($for === 'product' && self::laVideo($filename)) {
                if (! Storage::directoryExists($key)) {
                    Storage::makeDirectory($key);
                }

                $duoi = strtolower($filename->getClientOriginalExtension() ?: 'mp4');
                $name = Str::random().'.'.$duoi;
                $path = $key.$name;

                Storage::putFileAs($key, $filename, $name);

                return [
                    'name' => $filename->getClientOriginalName(),
                    'uuid' => $uuid,
                    'extension' => $duoi,
                    'path' => $path,
                    'medium' => null,
                    'thumbnail' => null,
                    'is_video' => 1,
                ];
            }

            if (! Storage::directoryExists($keyThumbnail)) {
                Storage::makeDirectory($keyThumbnail);
            }

            if (! Storage::directoryExists($keyMedium)) {
                Storage::makeDirectory($keyMedium);
            }

            if (! Storage::directoryExists($key)) {
                Storage::makeDirectory($key);
            }

            if (HeicToJpg::isHeic($filename->path())) {
                $nameThumbnail = Str::random().'.jpg';
                $pathThumbnail = $keyThumbnail.$nameThumbnail;

                $nameMedium = Str::random().'.webp';
                $pathMedium = $keyMedium.$nameMedium;

                $name = Str::random().'.jpg';
                $path = $key.$name;

                $manager = new ImageManager(new Driver);

                $heicPath = '/var/www/html/api/storage/app/private/'.$filename->store('images-heic');

                $fileNameHeic = str_replace('/var/www/html/api/storage/app/private/images-heic/', '', $heicPath);
                $fileNameJpg = str_replace('.heic', '.jpg', $fileNameHeic);
                $jpgPath = '/var/www/html/api/storage/app/private/'.$fileNameJpg;
                exec("convert {$heicPath} {$jpgPath}");

                $image = $manager->read($jpgPath);

                $image->save(Storage::path($path), progressive: true, quality: 70);
                $image->scaleDown(width: $rongMedium)->save(Storage::path($pathMedium), quality: $chatLuongMedium);
                $image->scaleDown(width: 200)->save(Storage::path($pathThumbnail), progressive: true, quality: 50);

                return [
                    'name' => $fileNameJpg,
                    'uuid' => $uuid,
                    'extension' => 'jpg',
                    'path' => $path,
                    'medium' => $pathMedium,
                    'thumbnail' => $pathThumbnail,
                ];
            } else {
                $nameThumbnail = Str::random().'.'.$filename->getClientOriginalExtension();
                $pathThumbnail = $keyThumbnail.$nameThumbnail;

                // Bản medium là ảnh hiện trên lưới sản phẩm/feedback → WebP, nhẹ hơn
                // JPEG cùng chất lượng ~40%. Ảnh gốc giữ đuôi cũ vì og:image /
                // JSON-LD dùng ảnh gốc, vài crawler mạng xã hội vẫn kén WebP.
                $nameMedium = Str::random().'.webp';
                $pathMedium = $keyMedium.$nameMedium;

                $name = Str::random().'.'.$filename->getClientOriginalExtension();
                $path = $key.$name;

                // Máy dev chưa cài Imagick thì dùng GD (production có Imagick nên không đổi hành vi)
                $manager = new ImageManager(extension_loaded('imagick') ? new Driver : new GdDriver);

                $image = $manager->read($filename->path());

                $image->save(Storage::path($path), progressive: true, quality: 70);
                $image->scaleDown(width: $rongMedium)->save(Storage::path($pathMedium), quality: $chatLuongMedium);
                $image->scaleDown(width: 200)->save(Storage::path($pathThumbnail), progressive: true, quality: 50);

                return [
                    'name' => $filename->getClientOriginalName(),
                    'uuid' => $uuid,
                    'extension' => $filename->extension(),
                    'path' => $path,
                    'medium' => $pathMedium,
                    'thumbnail' => $pathThumbnail,
                ];
            }
        });

        return $keys->map(function ($item) use ($for) {
            if ($for == 'product') {
                $file = ProductImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                    'is_video' => $item['is_video'] ?? 0,
                ]);
            } elseif ($for == 'category') {
                $file = CategoryImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'user') {
                $file = UserImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'ingredient') {
                $file = IngredientImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'feedback') {
                $file = Feedback::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'blog') {
                $file = BlogImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'contact') {
                $file = ContactImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'order_item') {
                $file = OrderItemImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'workshop') {
                $file = WorkshopImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            } elseif ($for == 'order') {
                $file = OrderImage::create([
                    'name' => $item['name'],
                    'path' => $item['path'],
                    'path_medium' => $item['medium'],
                    'path_thumbnail' => $item['thumbnail'],
                    'key' => $item['path'],
                    'uuid' => $item['uuid'],
                ]);
            }

            return [
                'filename' => $file->name,
                'key' => $file->path,
                'uuid' => $file->uuid,
                // Video không có bản thu nhỏ nên url_thumbnail rỗng — trả url gốc
                // để admin còn xem trước được ngay sau khi tải lên.
                'url' => $file->url_thumbnail ?: $file->url,
                'url_full' => $file->url,
                'is_video' => (int) ($item['is_video'] ?? 0),
            ];
        });
    }
}
