<?php

namespace App\Modules\Ingredient\Get;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GetController extends Controller
{
    protected GetFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetFeature::class);
    }

    /**
     * @param GetRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(GetRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
