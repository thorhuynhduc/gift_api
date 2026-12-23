<?php

namespace Database\Seeders\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\ImageManager;
use Ramsey\Uuid\Uuid;

/**
 * Chép ảnh mẫu (database/seeders/assets) vào storage theo đúng cách UploadFeature làm:
 * ảnh gốc JPG (og:image / JSON-LD), bản medium WebP, thumbnail 200px — để MediaFeature
 * phục vụ được qua /api/v1/media/... như ảnh admin tải lên.
 */
class AnhMau
{
    /**
     * @param  string  $file  đường dẫn tuyệt đối tới ảnh mẫu
     * @param  string  $for  thư mục con: product | category | blog
     * @return array{name:string, uuid:string, extension:string, path:string, key:string, path_medium:string, path_thumbnail:string}
     */
    public static function luu(string $file, string $for): array
    {
        $key = "tmp/{$for}/";
        $keyMedium = "tmp-medium/{$for}/";
        $keyThumbnail = "tmp-thumbnail/{$for}/";

        foreach ([$key, $keyMedium, $keyThumbnail] as $dir) {
            if (! Storage::directoryExists($dir)) {
                Storage::makeDirectory($dir);
            }
        }

        $path = $key.Str::random().'.jpg';
        $pathMedium = $keyMedium.Str::random().'.webp';
        $pathThumbnail = $keyThumbnail.Str::random().'.jpg';

        // Ảnh sản phẩm 720px q65 giống UploadFeature; chỗ khác 800px q75
        [$rong, $chatLuong] = $for === 'product' ? [720, 65] : [800, 75];

        // Máy dev nhiều khi thiếu Imagick → dùng GD (cần hỗ trợ WebP)
        $driver = extension_loaded('imagick') ? new ImagickDriver : new GdDriver;
        $image = (new ImageManager($driver))->read($file);
        $image->save(Storage::path($path), progressive: true, quality: 80);
        $image->scaleDown(width: $rong)->save(Storage::path($pathMedium), quality: $chatLuong);
        $image->scaleDown(width: 200)->save(Storage::path($pathThumbnail), progressive: true, quality: 60);

        return [
            'name' => basename($file),
            'uuid' => (string) Uuid::uuid4(),
            'extension' => 'jpg',
            'path' => $path,
            'key' => $path,
            'path_medium' => $pathMedium,
            'path_thumbnail' => $pathThumbnail,
        ];
    }
}
