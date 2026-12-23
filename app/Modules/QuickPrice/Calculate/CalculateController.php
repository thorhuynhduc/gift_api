<?php

namespace App\Modules\QuickPrice\Calculate;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CalculateController extends Controller
{
    protected CalculateFeature $feature;

    public function __construct()
    {
        $this->feature = app(CalculateFeature::class);
    }

    public function __invoke(CalculateRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
