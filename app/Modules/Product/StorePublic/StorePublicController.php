<?php

namespace App\Modules\Product\StorePublic;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class StorePublicController extends Controller
{
    protected StorePublicFeature $feature;

    public function __construct()
    {
        $this->feature = app(StorePublicFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(StorePublicRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
