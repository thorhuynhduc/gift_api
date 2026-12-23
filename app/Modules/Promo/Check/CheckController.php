<?php

namespace App\Modules\Promo\Check;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CheckController extends Controller
{
    protected CheckFeature $feature;

    public function __construct()
    {
        $this->feature = app(CheckFeature::class);
    }

    public function __invoke(CheckRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
