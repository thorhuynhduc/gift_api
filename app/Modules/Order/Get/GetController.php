<?php

namespace App\Modules\Order\Get;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class GetController extends Controller
{
    protected GetFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetFeature::class);
    }

    public function __invoke(GetRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
