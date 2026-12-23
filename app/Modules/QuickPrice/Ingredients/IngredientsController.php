<?php

namespace App\Modules\QuickPrice\Ingredients;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class IngredientsController extends Controller
{
    protected IngredientsFeature $feature;

    public function __construct()
    {
        $this->feature = app(IngredientsFeature::class);
    }

    public function __invoke(): JsonResponse
    {
        return $this->success($this->feature->handle());
    }
}
