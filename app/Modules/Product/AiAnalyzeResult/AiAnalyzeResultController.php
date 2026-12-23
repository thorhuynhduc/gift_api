<?php

namespace App\Modules\Product\AiAnalyzeResult;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AiAnalyzeResultController extends Controller
{
    protected AiAnalyzeResultFeature $feature;

    public function __construct()
    {
        $this->feature = app(AiAnalyzeResultFeature::class);
    }

    public function __invoke($token): JsonResponse
    {
        return $this->success($this->feature->handle($token));
    }
}
