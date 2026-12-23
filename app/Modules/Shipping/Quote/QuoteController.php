<?php

namespace App\Modules\Shipping\Quote;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class QuoteController extends Controller
{
    protected QuoteFeature $feature;

    public function __construct()
    {
        $this->feature = app(QuoteFeature::class);
    }

    public function __invoke(QuoteRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
