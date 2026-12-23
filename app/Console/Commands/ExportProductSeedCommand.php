<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExportProductSeedCommand extends Command
{
    protected $signature = 'products:export-seed
        {--file=storage/app/seed/products_seed.json : Đường dẫn file JSON xuất ra}';

    protected $description = 'Xuất toàn bộ sản phẩm + ảnh + loài hoa + danh mục ra file JSON để seed lên môi trường khác.';

    public function handle(): int
    {
        $ingredientImages = DB::table('ingredient_images')->get()->groupBy('ingredient_id');

        $ingredients = DB::table('ingredients')->orderBy('id')->get()->map(function ($i) use ($ingredientImages) {
            return [
                'uuid'   => $i->uuid,
                'name'   => $i->name,
                'price'  => $i->price,
                'status' => $i->status,
                'images' => collect($ingredientImages->get($i->id, []))->map(fn ($img) => [
                    'name'           => $img->name,
                    'uuid'           => $img->uuid,
                    'extension'      => $img->extension,
                    'path'           => $img->path,
                    'path_medium'    => $img->path_medium,
                    'path_thumbnail' => $img->path_thumbnail,
                    'key'            => $img->key,
                ])->values()->all(),
            ];
        })->values()->all();

        $images = DB::table('product_images')->whereNotNull('product_id')->get()->groupBy('product_id');
        $flowerNames = DB::table('ingredients')->pluck('name', 'id');
        $flowers = DB::table('product_ingredients')->get()->groupBy('product_id');
        $categoryNames = DB::table('categories')->pluck('name', 'id');
        $categories = DB::table('category_product')->get()->groupBy('product_id');

        $products = DB::table('products')->whereNull('deleted_at')->orderBy('id')->get()
            ->map(function ($p) use ($images, $flowers, $flowerNames, $categories, $categoryNames) {
                return [
                    'uuid'                   => $p->uuid,
                    'name'                   => $p->name,
                    'short_description'      => $p->short_description,
                    'description'            => $p->description,
                    'additional_information' => $p->additional_information,
                    'price'                  => $p->price,
                    'is_sale'                => $p->is_sale,
                    'is_new'                 => $p->is_new,
                    'is_sold'                => $p->is_sold,
                    'status'                 => $p->status,
                    'categories'             => collect($categories->get($p->id, []))
                        ->map(fn ($c) => $categoryNames->get($c->category_id))->filter()->values()->all(),
                    'images'                 => collect($images->get($p->id, []))->map(fn ($img) => [
                        'name'           => $img->name,
                        'uuid'           => $img->uuid,
                        'extension'      => $img->extension,
                        'path'           => $img->path,
                        'key'            => $img->key,
                        'path_thumbnail' => $img->path_thumbnail,
                        'path_medium'    => $img->path_medium,
                    ])->values()->all(),
                    'flowers'                => collect($flowers->get($p->id, []))->map(fn ($f) => [
                        'name'     => $flowerNames->get($f->ingredient_id),
                        'quantity' => $f->quantity,
                    ])->filter(fn ($f) => $f['name'])->values()->all(),
                ];
            })->values()->all();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'ingredients' => $ingredients,
            'products'    => $products,
        ];

        $file = base_path($this->option('file'));
        @mkdir(dirname($file), 0775, true);
        file_put_contents($file, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $this->info(sprintf(
            '✔ Đã xuất %d sản phẩm, %d loài hoa → %s (%s)',
            count($products), count($ingredients), $file, $this->humanSize(filesize($file))
        ));

        return self::SUCCESS;
    }

    private function humanSize(int $bytes): string
    {
        return $bytes > 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024) . ' KB';
    }
}
