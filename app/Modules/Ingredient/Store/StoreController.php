<?php

namespace App\Modules\Ingredient\Store;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class StoreController extends Controller
{
    protected StoreFeature $feature;

    public function __construct()
    {
        $this->feature = app(StoreFeature::class);
    }

    /**
     * @param StoreRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(StoreRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
