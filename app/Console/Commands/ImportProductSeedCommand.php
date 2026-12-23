<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class ImportProductSeedCommand extends Command
{
    protected $signature = 'products:import-seed
        {file : File JSON tạo bởi products:export-seed}
        {--dry-run : Chỉ in ra thay đổi, không ghi DB}';

    protected $description = 'Seed sản phẩm + ảnh + loài hoa + danh mục từ file JSON (upsert theo uuid/tên, chạy lại nhiều lần an toàn).';

    public function handle(): int
    {
        $path = $this->argument('file');
        if (!is_file($path)) {
            $this->error("Không tìm thấy file: {$path}");
            return self::FAILURE;
        }

        $data = json_decode(file_get_contents($path), true);
        if (!is_array($data) || !isset($data['products'])) {
            $this->error('JSON không hợp lệ (thiếu key products).');
            return self::FAILURE;
        }

        $dryRun = (bool)$this->option('dry-run');
        $now = now();

        $categories = DB::table('categories')->get()->keyBy(fn ($c) => mb_strtolower($c->name));

        // 1. Loài hoa: upsert theo tên (case-insensitive)
        $ingredientIds = [];
        $newIngredients = 0;
        $existing = DB::table('ingredients')->get()->keyBy(fn ($i) => mb_strtolower($i->name));

        foreach ($data['ingredients'] ?? [] as $ing) {
            $key = mb_strtolower($ing['name']);
            $row = $existing->get($key);

            if ($row) {
                $ingredientIds[$key] = $row->id;
                if (!$dryRun && $ing['price'] !== null && $row->price === null) {
                    DB::table('ingredients')->where('id', $row->id)->update(['price' => $ing['price'], 'updated_at' => $now]);
                }
                continue;
            }

            $newIngredients++;
            if ($dryRun) continue;

            $id = DB::table('ingredients')->insertGetId([
                'uuid'       => $ing['uuid'] ?: (string)Uuid::uuid4(),
                'name'       => $ing['name'],
                'price'      => $ing['price'],
                'status'     => $ing['status'] ?? 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $ingredientIds[$key] = $id;

            foreach ($ing['images'] ?? [] as $img) {
                DB::table('ingredient_images')->insert([
                    'ingredient_id'  => $id,
                    'name'           => $img['name'],
                    'uuid'           => $img['uuid'],
                    'extension'      => $img['extension'],
                    'path'           => $img['path'],
                    'path_medium'    => $img['path_medium'],
                    'path_thumbnail' => $img['path_thumbnail'],
                    'key'            => $img['key'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }

        // 2. Sản phẩm: upsert theo uuid
        $created = 0; $updated = 0; $missingCategories = [];

        foreach ($data['products'] as $p) {
            $attrs = [
                'name'                   => $p['name'],
                'short_description'      => $p['short_description'],
                'description'            => $p['description'],
                'additional_information' => $p['additional_information'],
                'price'                  => $p['price'],
                'is_sale'                => $p['is_sale'],
                'is_new'                 => $p['is_new'],
                'is_sold'                => $p['is_sold'],
                'status'                 => $p['status'],
                'updated_at'             => $now,
            ];

            $row = DB::table('products')->where('uuid', $p['uuid'])->first();

            if ($row) {
                $updated++;
                $productId = $row->id;
                if (!$dryRun) DB::table('products')->where('id', $productId)->update($attrs);
            } else {
                $created++;
                if ($dryRun) continue;
                $productId = DB::table('products')->insertGetId($attrs + ['uuid' => $p['uuid'], 'created_at' => $now]);
            }

            if ($dryRun) continue;

            // Ảnh: thay toàn bộ theo seed
            DB::table('product_images')->where('product_id', $productId)->delete();
            foreach ($p['images'] as $img) {
                DB::table('product_images')->insert([
                    'product_id'     => $productId,
                    'name'           => $img['name'],
                    'uuid'           => $img['uuid'],
                    'extension'      => $img['extension'],
                    'path'           => $img['path'],
                    'key'            => $img['key'],
                    'path_thumbnail' => $img['path_thumbnail'],
                    'path_medium'    => $img['path_medium'],
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            // Danh mục: map theo tên
            DB::table('category_product')->where('product_id', $productId)->delete();
            foreach ($p['categories'] as $catName) {
                $category = $categories->get(mb_strtolower($catName));
                if (!$category) {
                    $missingCategories[$catName] = true;
                    continue;
                }
                DB::table('category_product')->insert([
                    'product_id'  => $productId,
                    'category_id' => $category->id,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }

            // Công thức hoa
            DB::table('product_ingredients')->where('product_id', $productId)->delete();
            foreach ($p['flowers'] as $flower) {
                $ingredientId = $ingredientIds[mb_strtolower($flower['name'])] ?? null;
                if (!$ingredientId) continue;
                DB::table('product_ingredients')->insert([
                    'product_id'    => $productId,
                    'ingredient_id' => $ingredientId,
                    'quantity'      => $flower['quantity'],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        if ($missingCategories) {
            $this->warn('⚠ Danh mục không tồn tại (bỏ qua): ' . implode(', ', array_keys($missingCategories)));
        }
        $this->info(sprintf(
            '✔ Xong%s. Sản phẩm: %d tạo mới, %d cập nhật. Loài hoa mới: %d.',
            $dryRun ? ' [DRY-RUN]' : '', $created, $updated, $newIngredients
        ));

        return self::SUCCESS;
    }
}
