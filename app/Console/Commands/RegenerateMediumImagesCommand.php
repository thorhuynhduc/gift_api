<?php

namespace App\Console\Commands;

use Core\Models\BlogImage;
use Core\Models\CategoryImage;
use Core\Models\Feedback;
use Core\Models\IngredientImage;
use Core\Models\ProductImage;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Imagick\Driver;
use Intervention\Image\ImageManager;

class RegenerateMediumImagesCommand extends Command
{
    protected $signature = 'images:regenerate-medium
        {--only= : Chỉ chạy một số loại, vd: product,feedback (mặc định tất cả)}
        {--width=800 : Bề rộng tối đa của bản medium}
        {--quality=75 : Chất lượng JPEG/WebP}
        {--format= : Đổi định dạng bản medium, vd: webp (mặc định giữ đuôi cũ)}
        {--keep-old : Không xoá file medium cũ — HTML đã cache (SWR) vẫn còn trỏ tới nó}
        {--dry-run : Chỉ in ra việc sẽ làm, không ghi file/DB}';

    protected $description = 'Tạo lại bản medium từ ảnh gốc (trước đây 300px q50 quá mờ). Ghi ra tên file mới rồi cập nhật path_medium để bust cache immutable.';

    private const MODELS = [
        'product'    => ProductImage::class,
        'category'   => CategoryImage::class,
        'feedback'   => Feedback::class,
        'blog'       => BlogImage::class,
        'ingredient' => IngredientImage::class,
    ];

    public function handle(): int
    {
        $width   = (int)$this->option('width');
        $quality = (int)$this->option('quality');
        $dryRun  = (bool)$this->option('dry-run');
        $format  = $this->option('format') ? strtolower($this->option('format')) : null;
        $keepOld = (bool)$this->option('keep-old');
        $only    = $this->option('only')
            ? array_map('trim', explode(',', $this->option('only')))
            : array_keys(self::MODELS);

        $manager = new ImageManager(new Driver());
        $done = $skipped = $failed = 0;

        foreach ($only as $kind) {
            $model = self::MODELS[$kind] ?? null;
            if (!$model) {
                $this->warn("Bỏ qua loại không hợp lệ: {$kind}");
                continue;
            }

            $rows = $model::query()->whereNotNull('path')->whereNotNull('path_medium')->get();
            $this->info("== {$kind}: {$rows->count()} ảnh ==");

            foreach ($rows as $row) {
                if (!Storage::exists($row->path)) {
                    $this->line("  skip (mất gốc): {$row->path}");
                    $skipped++;
                    continue;
                }

                $oldMedium = $row->path_medium;
                $ext       = strtolower(pathinfo($oldMedium, PATHINFO_EXTENSION) ?: 'jpg');
                if ($ext === 'heic') $ext = 'jpg';
                if ($format) $ext = $format;
                $newMedium = dirname($oldMedium) . '/' . Str::random() . '.' . $ext;

                if ($dryRun) {
                    $this->line("  [dry] {$oldMedium} -> {$newMedium}");
                    $done++;
                    continue;
                }

                try {
                    $image = $manager->read(storage_path('app/private/' . $row->path));
                    $image->scaleDown(width: $width)
                        ->save(storage_path('app/private/' . $newMedium), progressive: true, quality: $quality);

                    $row->path_medium = $newMedium;
                    $row->save();

                    if (!$keepOld && $oldMedium !== $newMedium && Storage::exists($oldMedium)) {
                        Storage::delete($oldMedium);
                    }
                    $done++;
                } catch (\Throwable $e) {
                    $this->error("  lỗi {$row->path}: {$e->getMessage()}");
                    $failed++;
                }
            }
        }

        $this->info("Xong: {$done} ảnh, bỏ qua {$skipped}, lỗi {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
