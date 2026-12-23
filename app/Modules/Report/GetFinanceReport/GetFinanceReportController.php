<?php

namespace App\Modules\Report\GetFinanceReport;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class GetFinanceReportController extends Controller
{
    protected GetFinanceReportFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetFinanceReportFeature::class);
    }

    public function __invoke(GetFinanceReportRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
