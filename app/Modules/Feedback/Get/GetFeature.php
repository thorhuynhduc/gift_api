<?php

namespace App\Modules\Feedback\Get;

use Core\Models\Feedback;
use Core\Services\BaseFeatures;
use Illuminate\Support\Collection;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): Collection
    {
        $query = Feedback::query()->whereNotNull('placement');

        if ($request->filled('placement')) {
            $query->where('placement', $request->input('placement'));
        }

        if ($request->boolean('active_only')) {
            $query->where('status', 1);
        }

        return $query->orderBy('sort_order')->orderBy('id')->get();
    }
}
