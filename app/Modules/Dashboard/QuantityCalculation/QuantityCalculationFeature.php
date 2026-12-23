<?php

namespace App\Modules\Dashboard\QuantityCalculation;

use Core\Models\Ingredient;
use Core\Models\Product;
use Core\Models\ProductIngredient;
use Core\Services\BaseFeatures;

class QuantityCalculationFeature extends BaseFeatures
{
    public function handle(QuantityCalculationRequest $request): array
    {
        $data = $request->input('data');

        if (empty($data)) return [];

        $result = [];
        foreach ($data as $key => $calculation) {
            $product = Product::where('id', $calculation['id'])->first();
            if (empty($product)) continue;

            $productIngredient = ProductIngredient::where('product_id', $product->id)->get();

            if ($productIngredient->isEmpty()) continue;

            foreach ($productIngredient as $ingredientData) {
                $ingredient = Ingredient::where('id', $ingredientData->ingredient_id)->first();

                if (empty($ingredient)) continue;

                if (array_key_exists($ingredient->id, $result)) {
                    $result[$ingredient->id]['quantity'] = $result[$ingredient->id]['quantity'] + $calculation['quantity'] * $ingredientData->quantity;
                    $result[$ingredient->id]['price'] = $result[$ingredient->id]['price'] + $calculation['quantity'] * $ingredientData->quantity * $ingredient->price;
                } else {
                    $result[$ingredient->id] = [
                        'name' => $ingredient->name,
                        'quantity' => $calculation['quantity'] * $ingredientData->quantity,
                        'price' => $calculation['quantity'] * $ingredientData->quantity * $ingredient->price,
                    ];
                }
            }
        }

        return $result;
    }
}
