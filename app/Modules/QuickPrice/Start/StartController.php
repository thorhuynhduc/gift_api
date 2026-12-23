<?php

namespace App\Modules\QuickPrice\Start;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class StartController extends Controller
{
    protected StartFeature $feature;

    public function __construct()
    {
        $this->feature = app(StartFeature::class);
    }

    public function __invoke(StartRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
