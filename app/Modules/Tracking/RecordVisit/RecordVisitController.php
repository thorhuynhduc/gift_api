<?php

namespace App\Modules\Tracking\RecordVisit;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class RecordVisitController extends Controller
{
    protected RecordVisitFeature $feature;

    public function __construct()
    {
        $this->feature = app(RecordVisitFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(RecordVisitRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
