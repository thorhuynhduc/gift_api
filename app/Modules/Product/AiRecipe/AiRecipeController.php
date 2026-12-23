<?php

namespace App\Modules\Product\AiRecipe;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class AiRecipeController extends Controller
{
    protected AiRecipeFeature $feature;

    public function __construct()
    {
        $this->feature = app(AiRecipeFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(AiRecipeRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
