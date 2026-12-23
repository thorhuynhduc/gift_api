<?php

namespace App\Modules\Setting\RefreshUsdRate;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class RefreshUsdRateController extends Controller
{
    protected RefreshUsdRateFeature $feature;

    public function __construct()
    {
        $this->feature = app(RefreshUsdRateFeature::class);
    }

    public function __invoke(): JsonResponse
    {
        return $this->success($this->feature->handle());
    }
}
