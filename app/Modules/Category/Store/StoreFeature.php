<?php

namespace App\Modules\Category\Store;

use Core\Models\Category;
use Core\Models\CategoryImage;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): mixed
    {
        $entity = Category::create([
            'name' => request('name'),
            'description' => request('description'),
            // Bản dịch (en, ko, zh, ru, ja, es) — tên + mô tả trang /<mã>/danh-muc/...; trống = tiếng Việt
            ...collect(\Core\Enums\Language::columns(['name', 'description']))
                ->mapWithKeys(fn ($c) => [$c => trim((string) request($c)) ?: null])->all(),
            'status' => request('status') ?? 'active',
        ]);

        foreach ($request->get('images') ?? [] as $image) {
            if (! CategoryImage::where('uuid', $image)->where('category_id', $entity->id)->exists()) {
                CategoryImage::where('uuid', $image)->update(['category_id' => $entity->id]);
            }
        }

        return $entity;
    }
}
