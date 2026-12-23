<?php

namespace App\Modules\Material\Store;

use Core\Models\Material;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): mixed
    {
        return Material::create([
            'name' => request('name'),
            // Tên dịch (en, ko, zh, ru, ja, es); trống = hiện tên tiếng Việt
            ...collect(\Core\Enums\Language::columns(['name']))
                ->mapWithKeys(fn ($c) => [$c => trim((string) request($c)) ?: null])->all(),
            'description' => request('description'),
            'status' => request('status') ?? 'active',
        ]);
    }
}
