<?php

namespace App\Modules\ColorTone\UpdateStatus;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class UpdateStatusController extends Controller
{
    protected UpdateStatusFeature $feature;

    public function __construct()
    {
        $this->feature = app(UpdateStatusFeature::class);
    }

    /**
     * @param UpdateStatusRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(UpdateStatusRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
