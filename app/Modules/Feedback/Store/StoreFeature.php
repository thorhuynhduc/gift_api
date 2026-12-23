<?php

namespace App\Modules\Feedback\Store;

use Core\Models\Feedback;
use Core\Services\BaseFeatures;
use Illuminate\Support\Collection;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request): Collection
    {
        $placement = $request->input('placement');
        $images    = $request->input('images', []);

        Feedback::where('placement', $placement)->whereNotIn('uuid', $images ?: ['__none__'])->delete();

        foreach ($images as $index => $uuid) {
            Feedback::where('uuid', $uuid)->update([
                'placement'  => $placement,
                'sort_order' => $index,
            ]);
        }

        return Feedback::where('placement', $placement)->orderBy('sort_order')->orderBy('id')->get();
    }
}
