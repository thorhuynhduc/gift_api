<?php

namespace App\Console\Commands;

use Core\Models\Category;
use Core\Models\CategoryProduct;
use Core\Models\Ingredient;
use Core\Models\Product;
use Core\Models\ProductIngredient;
use Illuminate\Console\Command;

class ApplyProductAnalysisCommand extends Command
{
    protected $signature = 'products:apply-analysis
        {file : File JSON kết quả phân tích ảnh}
        {--dry-run : Chỉ in ra thay đổi, không ghi DB}';

    protected $description = 'Cập nhật tên/mô tả/danh mục/thành phần bó hoa cho sản phẩm từ file JSON phân tích ảnh. Loài hoa chưa có sẽ được thêm mới.';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!is_file($path)) {
            $this->error("Không tìm thấy file: {$path}");
            return self::FAILURE;
        }

        $items = json_decode(file_get_contents($path), true);
        if (!is_array($items)) {
            $this->error('JSON không hợp lệ.');
            return self::FAILURE;
        }

        $dryRun     = (bool)$this->option('dry-run');
        $categories = Category::all()->keyBy(fn ($c) => mb_strtolower($c->name));
        $newFlowers = [];
        $ok = 0; $fail = 0;

        foreach ($items as $item) {
            $product = Product::find($item['product_id'] ?? 0);
            if (!$product) {
                $this->error("  ✗ Không tìm thấy product #" . ($item['product_id'] ?? '?'));
                $fail++;
                continue;
            }

            $flowerNames = collect($item['flowers'] ?? [])->pluck('name')->implode(', ');
            $this->line(sprintf(
                '  #%d "%s" → "%s" · %s · [%s]',
                $product->id, $product->name, $item['name'] ?? $product->name,
                $item['category'] ?? '—', $flowerNames
            ));

            if ($dryRun) { $ok++; continue; }

            $product->update(array_filter([
                'name'              => $item['name'] ?? null,
                'short_description' => $item['short_description'] ?? null,
                'description'       => $item['description'] ?? null,
            ]));

            if (!empty($item['category'])) {
                $category = $categories->get(mb_strtolower($item['category']));
                if ($category) {
                    CategoryProduct::where('product_id', $product->id)->delete();
                    CategoryProduct::create(['category_id' => $category->id, 'product_id' => $product->id]);
                } else {
                    $this->warn("    ⚠ Danh mục không tồn tại: {$item['category']}");
                }
            }

            if (!empty($item['flowers'])) {
                ProductIngredient::where('product_id', $product->id)->delete();
                foreach ($item['flowers'] as $flower) {
                    $name = trim($flower['name'] ?? '');
                    if ($name === '') continue;

                    $ingredient = Ingredient::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
                    if (!$ingredient) {
                        $ingredient = Ingredient::create(['name' => $name, 'uuid' => (string)\Ramsey\Uuid\Uuid::uuid4()]);
                        $newFlowers[] = $name;
                    }

                    ProductIngredient::create([
                        'ingredient_id' => $ingredient->id,
                        'product_id'    => $product->id,
                        'quantity'      => max(1, (int)($flower['quantity'] ?? 1)),
                    ]);
                }
            }

            $ok++;
        }

        $this->newLine();
        if ($newFlowers) {
            $this->info('Loài hoa MỚI đã thêm: ' . implode(', ', array_unique($newFlowers)));
        }
        $this->info("✔ Xong. Cập nhật {$ok}, lỗi {$fail}." . ($dryRun ? ' [DRY-RUN]' : ''));

        return $fail ? self::FAILURE : self::SUCCESS;
    }
}
