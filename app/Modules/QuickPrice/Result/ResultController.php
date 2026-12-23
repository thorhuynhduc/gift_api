<?php

namespace App\Modules\QuickPrice\Result;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ResultController extends Controller
{
    protected ResultFeature $feature;

    public function __construct()
    {
        $this->feature = app(ResultFeature::class);
    }

    public function __invoke($token): JsonResponse
    {
        return $this->success($this->feature->handle($token));
    }
}
