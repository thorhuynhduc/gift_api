<?php

namespace App\Modules\Dashboard\QuantityCalculation;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class QuantityCalculationController extends Controller
{
    protected QuantityCalculationFeature $feature;

    public function __construct()
    {
        $this->feature = app(QuantityCalculationFeature::class);
    }

    /**
     * @param QuantityCalculationRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(QuantityCalculationRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
