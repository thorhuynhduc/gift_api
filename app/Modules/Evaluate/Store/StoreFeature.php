<?php

namespace App\Modules\Evaluate\Store;

use Core\Models\Evaluate;
use Core\Services\BaseFeatures;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request)
    {
        $entity = Evaluate::create([
            'name'       => request('name'),
            'email'      => request('email'),
            'product_id' => request('product_id'),
            'evaluate'   => request('evaluate'),
            'rating'     => request('rating'),
        ]);

        $entity->total = Evaluate::where('product_id', $entity->product_id)->count();

        return $entity;
    }
}
