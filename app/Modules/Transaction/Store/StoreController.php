<?php

namespace App\Modules\Transaction\Store;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class StoreController extends Controller
{
    protected StoreFeature $feature;

    public function __construct()
    {
        $this->feature = app(StoreFeature::class);
    }

    public function __invoke(StoreRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
