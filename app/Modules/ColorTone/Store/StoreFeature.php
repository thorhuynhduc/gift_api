<?php

namespace App\Modules\ColorTone\Store;

use Core\Models\ColorTone;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): mixed
    {
        return ColorTone::create([
            'name' => request('name'),
            // Tên dịch (en, ko, zh, ru, ja, es); trống = hiện tên tiếng Việt
            ...collect(\Core\Enums\Language::columns(['name']))
                ->mapWithKeys(fn ($c) => [$c => trim((string) request($c)) ?: null])->all(),
            'description' => request('description'),
            'status' => request('status') ?? 'active',
        ]);
    }
}
