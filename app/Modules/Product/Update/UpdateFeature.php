<?php

namespace App\Modules\Product\Update;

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

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = Product::findOrFail($id);

        $entity->name = ! empty(request('name')) ? request('name') : $entity->name;
        // has() chứ không empty(): admin xoá trắng ô là muốn bỏ bản dịch
        // (website quay về hiện tên tiếng Việt), không phải "giữ nguyên".
        // Áp cho mọi ngôn ngữ dịch (en, ko, zh, ru, ja, es)
        foreach (\Core\Enums\Language::columns(['name', 'short_description', 'description']) as $cot) {
            if ($request->has($cot)) {
                $entity->{$cot} = trim((string) $request->input($cot)) ?: null;
            }
        }
        $entity->short_description = ! empty(request('short_description')) ? request('short_description') : $entity->short_description;
        $entity->description = ! empty(request('description')) ? request('description') : $entity->description;
        $entity->additional_information = ! empty(request('additional_information')) ? request('additional_information') : $entity->additional_information;
        $entity->status = ! empty(request('status')) ? request('status') : $entity->status;
        $giaCu = (int) $entity->price;
        $entity->price = ! empty(request('price')) ? request('price') : $entity->price;
        if ($request->has('price_auto')) {
            $entity->price_auto = $request->boolean('price_auto');
        } elseif ((int) $entity->price !== $giaCu) {
            // Client không gửi cờ mà sửa tay giá của mẫu giá tự động → chuyển về giá
            // tay, không thì afterChange() bên dưới ghi đè mất giá vừa nhập.
            $entity->price_auto = false;
        }
        if ($request->has('complex_wrap')) {
            $entity->complex_wrap = $request->boolean('complex_wrap');
        }
        $entity->is_sale = $request->has('is_sale') ? (int) $request->boolean('is_sale') : $entity->is_sale;
        $entity->is_new = $request->has('is_new') ? (int) $request->boolean('is_new') : $entity->is_new;
        $entity->is_sold = $request->has('is_sold') ? (int) $request->boolean('is_sold') : $entity->is_sold;
        $entity->is_sellable = $request->has('is_sellable') ? (int) $request->boolean('is_sellable') : $entity->is_sellable;
        // Admin tự bật/tắt bán → bỏ đánh dấu "tự ẩn": tắt tay thì không bị tự bật lại.
        // Bật tay mà loài hoa vẫn hết hàng thì afterChange() bên dưới ẩn lại ngay.
        if ($entity->isDirty('is_sellable')) {
            $entity->hidden_reason = null;
        }
        // `has()` chứ không phải `! empty()`: xoá trắng ô (về mức chung) và đặt 0
        // (giao được trong ngày) đều là giá trị falsy nhưng đều phải lưu được.
        if ($request->has('lead_days')) {
            $entity->lead_days = LeadTimeHelper::productDays($request->input('lead_days'));
        }
        // `has()` vì bỏ trống ô chất liệu (gỡ chất liệu khỏi mẫu) là thao tác hợp lệ.
        if ($request->has('material_id')) {
            $entity->material_id = $request->input('material_id') ?: null;
        }
        // Ghim/bỏ ghim mẫu ở hàng nổi bật trang chủ. Gửi rỗng = bỏ ghim, nên
        // `has()` chứ không `! empty()` — giống hệt hai ô ngay trên.
        if ($request->has('featured_order')) {
            $entity->featured_order = $request->input('featured_order') !== null && $request->input('featured_order') !== ''
                ? (int) $request->input('featured_order')
                : null;
        }

        // has(): gửi [] là bỏ bảng size; không gửi là giữ nguyên. Vai trò biên tập
        // sửa được tên/kích thước/ghi chú nhưng phụ thu giữ theo giá cũ (key).
        if ($request->has('sizes')) {
            $entity->sizes = \App\Services\ProductSizes::normalize(
                $request->input('sizes') ?: [],
                $entity->sizes,
                ! \App\Services\RolePermissions::isAdmin(auth('api')->user()?->role)
            );
        }

        $entity->save();

        if ($request->get('images')) {
            ProductImage::where('product_id', $entity->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (! ProductImage::where('uuid', $image)->where('product_id', $entity->id)->exists()) {
                    ProductImage::where('uuid', $image)->update(['product_id' => $entity->id]);
                }
            }
        }

        // `has()` chứ không phải `get()`: mảng rỗng là ý "bỏ hết danh mục", còn
        // `get()` coi nó là falsy nên bỏ qua luôn — sửa sản phẩm để gỡ danh mục
        // cuối cùng sẽ không có tác dụng gì.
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
            $tagNotIn = Tag::whereNotIn('name', $request->get('tags'))->get()->pluck('id')->toArray();

            ProductTag::where('product_id', $entity->id)->whereIn('tag_id', $tagNotIn)->delete();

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

        // Công thức có thể vừa đổi → tính lại giá / ẩn-hiện theo giá + còn hàng loài hoa
        RecipePriceSync::afterChange([(int) $entity->id], auth()->id());

        return $entity->refresh();
    }
}
