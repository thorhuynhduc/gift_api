<?php

namespace App\Modules\Product\AiAnalyze;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AiAnalyzeController extends Controller
{
    protected AiAnalyzeFeature $feature;

    public function __construct()
    {
        $this->feature = app(AiAnalyzeFeature::class);
    }

    public function __invoke(AiAnalyzeRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
