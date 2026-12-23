<?php

namespace App\Modules\Payment\Store;

use Illuminate\Http\JsonResponse;

class CreatePaymentLinkController
{
    public function __invoke(
        CreatePaymentLinkRequest $request,
        CreatePaymentLinkFeature $feature
    ): JsonResponse {
        return response()->json($feature->handle($request->validated()));
    }
}
