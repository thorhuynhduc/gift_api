<?php

namespace App\Modules\User\GetDetail;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GetDetailController extends Controller
{
    protected GetDetailFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetDetailFeature::class);
    }

    /**
     * @param GetDetailRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(GetDetailRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
