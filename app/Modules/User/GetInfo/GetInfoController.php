<?php

namespace App\Modules\User\GetInfo;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GetInfoController extends Controller
{
    protected GetInfoFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetInfoFeature::class);
    }

    /**
     * @param GetInfoRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(GetInfoRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
