<?php

namespace App\Modules\Material\UpdateStatus;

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
     * @throws Exception
     */
    public function __invoke(UpdateStatusRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
