<?php

namespace App\Modules\Order\StoreCustom;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class StoreCustomController extends Controller
{
    protected StoreCustomFeature $feature;

    public function __construct()
    {
        $this->feature = app(StoreCustomFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(StoreCustomRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
