<?php

namespace App\Modules\Product\StorePublic;

use Core\Models\CategoryProduct;
use Core\Models\Ingredient;
use Core\Models\Product;
use Core\Models\ProductImage;
use Core\Models\ProductIngredient;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class StorePublicFeature extends BaseFeatures
{
    public function handle(StorePublicRequest $request): Product
    {
        return DB::transaction(function () use ($request) {
            $product = Product::create([
                'uuid' => (string) Uuid::uuid4(),
                'name' => $request->input('name'),
                'short_description' => $request->input('short_description'),
                'description' => $request->input('description'),
                'price' => $request->input('price'),
                'is_sale' => (int) $request->boolean('is_sale'),
                'is_new' => (int) $request->boolean('is_new'),
                'is_sold' => (int) $request->boolean('is_sold'),
                // Thợ tạo nhanh ở /hoa: luôn vào diện chưa thể bán, chờ soát lại
                'is_sellable' => 0,
            ]);

            foreach ((array) $request->input('images', []) as $imageUuid) {
                ProductImage::where('uuid', $imageUuid)->update(['product_id' => $product->id]);
            }

            if ($request->filled('category')) {
                CategoryProduct::firstOrCreate([
                    'category_id' => $request->input('category'),
                    'product_id' => $product->id,
                ]);
            }

            foreach ((array) $request->input('bouquets', []) as $bouquet) {
                $name = trim($bouquet['name']);
                if ($name === '') {
                    continue;
                }

                // Loại hoa mới chưa có trong kho → tự tạo (ảnh cập nhật sau ở mục Loài hoa)
                $ingredient = Ingredient::firstOrCreate(
                    ['name' => $name],
                    ['uuid' => (string) Uuid::uuid4(), 'unit' => $bouquet['unit'] ?? 'bông', 'status' => 'active']
                );

                ProductIngredient::create([
                    'ingredient_id' => $ingredient->id,
                    'product_id' => $product->id,
                    'quantity' => max(1, (int) $bouquet['quantity']),
                ]);
            }

            return $product->load('images', 'categories');
        });
    }
}
