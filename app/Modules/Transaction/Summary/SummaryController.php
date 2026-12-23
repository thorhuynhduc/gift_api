<?php

namespace App\Modules\Transaction\Summary;

use App\Modules\Transaction\Get\GetRequest;
use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class SummaryController extends Controller
{
    protected SummaryFeature $feature;

    public function __construct()
    {
        $this->feature = app(SummaryFeature::class);
    }

    public function __invoke(GetRequest $request): JsonResponse
    {
        return $this->success($this->feature->handle($request));
    }
}
