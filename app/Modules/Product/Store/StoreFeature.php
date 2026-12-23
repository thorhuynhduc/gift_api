<?php

namespace App\Modules\Product\Store;

use App\Services\IngredientCatalog;
use App\Services\RecipePriceSync;
use Core\Helpers\LeadTimeHelper;
use Core\Models\Ingredient;
use Core\Models\Product;
use Core\Models\ProductImage;
use Core\Models\ProductIngredient;
use Core\Models\ProductTag;
use Core\Models\Tag;
use Core\Services\BaseFeatures;
use Ramsey\Uuid\Uuid;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request)
    {
        $entity = Product::create([
            'uuid' => (string) Uuid::uuid4(),
            'name' => request('name'),
            'short_description' => request('short_description'),
            'description' => request('description'),
            // Bản dịch (en, ko, zh, ru, ja, es) cho website /<mã>; trống = hiện bản tiếng Việt
            ...collect(\Core\Enums\Language::columns(['name', 'short_description', 'description']))
                ->mapWithKeys(fn ($c) => [$c => trim((string) $request->input($c)) ?: null])->all(),
            'additional_information' => request('additional_information'),
            'price' => request('price'),
            // Vai trò biên tập: phụ thu luôn 0 (không đặt được giá) — admin đặt sau
            'sizes' => \App\Services\ProductSizes::normalize(
                $request->input('sizes'), null, ! \App\Services\RolePermissions::isAdmin(auth('api')->user()?->role)
            ),
            // Giá tự động theo công thức: afterChange() cuối hàm ghi giá đề xuất
            'price_auto' => (int) request()->boolean('price_auto'),
            // Gói phức tạp: giá đề xuất cộng thêm phí gói (màn Giá đề xuất)
            'complex_wrap' => (int) request()->boolean('complex_wrap'),
            'is_sale' => request('is_sale') ?? 0,
            'is_new' => request('is_new') ?? 0,
            'is_sold' => request('is_sold') ?? 0,
            // Mặc định CHƯA thể bán: tạo xong còn phải soát giá và danh mục
            'is_sellable' => (int) request()->boolean('is_sellable'),
            // Số ngày đặt trước riêng của mẫu này. null = theo mức chung ở /settings.
            'lead_days' => LeadTimeHelper::productDays($request->input('lead_days')),
            'material_id' => $request->input('material_id') ?: null,
        ]);

        if ($request->get('images')) {
            ProductImage::where('product_id', $entity->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (! ProductImage::where('uuid', $image)->where('product_id', $entity->id)->exists()) {
                    ProductImage::where('uuid', $image)->update(['product_id' => $entity->id]);
                }
            }
        }

        // Một sản phẩm thuộc được nhiều danh mục / nhiều tông màu — bảng pivot
        // vốn đã cho phép, sync() ghi đúng danh sách gửi lên.
        if ($request->has('categories')) {
            $entity->categories()->sync($request->get('categories') ?: []);
        }

        if ($request->has('color_tones')) {
            $entity->colorTones()->sync($request->get('color_tones') ?: []);
        }

        if ($request->get('bouquets')) {
            ProductIngredient::where('product_id', $entity->id)->delete();

            foreach ($request->get('bouquets') as $bouquet) {
                $id = $bouquet['id'] ?? null;
                $name = $bouquet['name'] ?? null;

                if (! $id && $name) {
                    // Dùng lại loài đã có theo tên hoặc tên gọi khác; chưa có mới tạo (giá 0)
                    $catalog ??= IngredientCatalog::load();
                    $id = $catalog->findOrCreate($name, $bouquet['unit'] ?? null, $bouquet['aliases'] ?? null)->id;
                }

                if ($id && Ingredient::where('id', $id)->exists()) {
                    ProductIngredient::create([
                        'ingredient_id' => $id,
                        'product_id' => $entity->id,
                        'quantity' => $bouquet['quantity'] ?? 1,
                    ]);
                }
            }
        }

        if ($request->get('tags')) {
            foreach ($request->get('tags') as $tag) {
                $tagExisted = Tag::where('name', $tag)->first();
                if (empty($tagExisted)) {
                    $tag = Tag::create([
                        'name' => $tag,
                        'description' => null,
                        'status' => 1,
                    ]);

                    ProductTag::create([
                        'tag_id' => $tag->id,
                        'product_id' => $entity->id,
                    ]);
                } else {
                    if (! ProductTag::where('tag_id', $tagExisted->id)->where('product_id', $entity->id)->exists()) {
                        ProductTag::create([
                            'tag_id' => $tagExisted->id,
                            'product_id' => $entity->id,
                        ]);
                    }
                }
            }
        }

        RecipePriceSync::afterChange([(int) $entity->id], auth()->id());

        return $entity->refresh();
    }
}
