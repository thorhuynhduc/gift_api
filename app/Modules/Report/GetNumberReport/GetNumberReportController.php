<?php

namespace App\Modules\Report\GetNumberReport;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GetNumberReportController extends Controller
{
    protected GetNumberReportFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetNumberReportFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(GetNumberReportRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
