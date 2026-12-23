<?php

namespace App\Console\Commands;

use App\Modules\File\Upload\UploadFeature;
use App\Modules\File\Upload\UploadRequest;
use Core\Models\Category;
use Core\Models\CategoryProduct;
use Core\Models\Ingredient;
use Core\Models\Product;
use Core\Models\ProductImage;
use Core\Models\ProductIngredient;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Ramsey\Uuid\Uuid;

class CreateProductsFromImagesCommand extends Command
{
    protected $signature = 'products:from-images
        {--dir= : Thư mục ảnh (mặc định <repo>/anh_hoa)}
        {--limit= : Chỉ xử lý N ảnh đầu}
        {--start=0 : Bỏ qua N ảnh đầu (tiếp tục lần chạy dở)}
        {--no-category : Không gán danh mục}
        {--no-bouquet : Không gán thành phần bó hoa}
        {--dry-run : Chỉ in ra việc sẽ làm, không upload/tạo}';

    protected $description = 'Tạo sản phẩm hàng loạt từ ảnh trong thư mục — mô phỏng luồng "Thêm sản phẩm" ở admin (upload ảnh + tạo product, giá trị random).';

    private const EXT = ['jpg', 'jpeg', 'png', 'webp', 'heic', 'gif'];

    private array $kinds   = ['Bó hoa', 'Giỏ hoa', 'Lẵng hoa', 'Bó', 'Hộp hoa'];
    private array $flowers = ['Hồng', 'Hồng Ecuador', 'Tulip', 'Cẩm Chướng', 'Hướng Dương', 'Baby', 'Cát Tường', 'Lan Hồ Điệp', 'Mao Lương', 'Thạch Thảo', 'Đồng Tiền', 'Ly', 'Mẫu Đơn', 'Cúc'];
    private array $moods   = ['Ngọt Ngào', 'Dịu Dàng', 'Yêu Thương', 'Rạng Rỡ', 'Tinh Khôi', 'Nồng Nàn', 'An Nhiên', 'Hạnh Phúc', 'Say Đắm', 'Mộng Mơ'];
    private array $shorts  = [
        'Bó hoa tươi thủ công bên sông Hàn, gói tay tỉ mỉ.',
        'Sắc hoa tươi mới mỗi ngày, phù hợp làm quà tặng.',
        'Thiết kế nhẹ nhàng, tông màu hài hoà, sang trọng.',
        'Món quà tinh tế cho người thương và dịp đặc biệt.',
        'Hoa nhập tươi lâu, đóng gói chỉn chu, giao nhanh Đà Nẵng.',
    ];
    private array $descs = [
        '<p>Được các nghệ nhân của Gift Da Nang lựa từng cành hoa tươi nhất trong ngày, phối màu hài hoà và gói tay thủ công. Thích hợp cho sinh nhật, kỷ niệm, khai trương hoặc gửi tặng người thương.</p>',
        '<p>Mỗi bó hoa là một câu chuyện — chăm chút từ khâu chọn hoa, tỉa lá đến buộc dây. Hoa được bảo quản mát, tươi lâu, kèm thiệp viết tay theo yêu cầu.</p>',
        '<p>Sản phẩm thủ công giới hạn, sắc màu có thể thay đổi đôi chút theo mùa để đảm bảo hoa luôn tươi mới nhất khi đến tay bạn.</p>',
    ];

    public function handle(): int
    {
        $dir     = rtrim($this->option('dir') ?: base_path('../anh_hoa'), '/');
        $dryRun  = (bool)$this->option('dry-run');
        $start   = (int)$this->option('start');
        $limit   = $this->option('limit') !== null ? (int)$this->option('limit') : null;
        $useCat  = !$this->option('no-category');
        $useBou  = !$this->option('no-bouquet');

        if (!is_dir($dir)) {
            $this->error("Không tìm thấy thư mục: {$dir}");
            return self::FAILURE;
        }

        $files = collect(scandir($dir))
            ->filter(fn ($f) => in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), self::EXT, true))
            ->sort()
            ->values();

        $total    = $files->count();
        $selected = $files->slice($start, $limit)->values();

        $this->info("▶ Tạo sản phẩm từ ảnh — {$dir}");
        $this->line("  Tổng {$total} ảnh · xử lý {$selected->count()} (bỏ qua {$start})" . ($dryRun ? '  [DRY-RUN]' : ''));

        if ($selected->isEmpty()) return self::SUCCESS;

        $categories  = $useCat ? Category::all() : collect();
        $ingredients = $useBou ? Ingredient::all() : collect();

        $ok = 0; $fail = 0;
        foreach ($selected as $i => $file) {
            $idx  = $start + $i + 1;
            $path = "{$dir}/{$file}";
            [$name, $price, $originalPrice, $isNew, $isSale] = $this->randomFields();
            $category = $categories->isNotEmpty() ? $categories->random() : null;
            $bouquets = $ingredients->isNotEmpty()
                ? $ingredients->random(min(random_int(1, 3), $ingredients->count()))
                : collect();

            if ($dryRun) {
                $this->line(sprintf(
                    "  [%d/%d] %s → \"%s\"  %s₫%s  cat=%s bó=%d%s",
                    $idx, $total, $file, $name, number_format($price, 0, ',', '.'),
                    $originalPrice ? ' (gốc ' . number_format($originalPrice, 0, ',', '.') . '₫)' : '',
                    $category->name ?? '—', $bouquets->count(),
                    ($isNew ? ' [Mới]' : '') . ($isSale ? ' [Sale]' : '')
                ));
                $ok++;
                continue;
            }

            try {
                $uuid = $this->uploadImage($path);

                $product = Product::create([
                    'uuid'              => (string)Uuid::uuid4(),
                    'name'              => $name,
                    'short_description' => $this->shorts[array_rand($this->shorts)],
                    'description'       => $this->descs[array_rand($this->descs)],
                    'price'             => $price,
                    'is_new'            => $isNew,
                    'is_sale'           => $isSale,
                    'is_sold'           => 0,
                    'status'            => 'active',
                ]);

                ProductImage::where('uuid', $uuid)->update(['product_id' => $product->id]);

                if ($category) {
                    CategoryProduct::create(['category_id' => $category->id, 'product_id' => $product->id]);
                }

                foreach ($bouquets as $ing) {
                    ProductIngredient::create([
                        'ingredient_id' => $ing->id,
                        'product_id'    => $product->id,
                        'quantity'      => random_int(3, 15),
                    ]);
                }

                $this->line(sprintf('  [%d/%d] ✓ #%d "%s" — %s₫  (%s)', $idx, $total, $product->id, $name, number_format($price, 0, ',', '.'), $file));
                $ok++;
            } catch (\Throwable $e) {
                $this->error(sprintf('  [%d/%d] ✗ %s: %s', $idx, $total, $file, $e->getMessage()));
                $fail++;
            }
        }

        $this->newLine();
        $this->info("✔ Xong. Thành công {$ok}, lỗi {$fail}.");
        return $fail ? self::FAILURE : self::SUCCESS;
    }

    private function randomFields(): array
    {
        $name   = $this->kinds[array_rand($this->kinds)] . ' ' . $this->flowers[array_rand($this->flowers)] . ' ' . $this->moods[array_rand($this->moods)];
        $price  = random_int(20, 150) * 10000;
        $isSale = random_int(1, 100) <= 35 ? 1 : 0;
        $original = $isSale ? (int)round($price * (1 + random_int(15, 40) / 100) / 10000) * 10000 : null;
        $isNew  = random_int(1, 100) <= 40 ? 1 : 0;

        return [$name, $price, $original, $isNew, $isSale];
    }

    private function uploadImage(string $path): string
    {
        $file = new UploadedFile(
            $path,
            basename($path),
            mime_content_type($path) ?: null,
            null,
            true
        );

        $request = UploadRequest::create('/file/upload', 'POST', ['for' => 'product']);
        $request->files->set('files', [$file]);

        $result = app(UploadFeature::class)->handle($request);
        $uuid   = $result->first()['uuid'] ?? ($result->first()->uuid ?? null);

        if (!$uuid) {
            throw new \RuntimeException('Upload không trả về uuid');
        }

        return $uuid;
    }
}
