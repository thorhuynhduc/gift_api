<?php

namespace App\Modules\Tracking\GetVisitStats;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GetVisitStatsController extends Controller
{
    protected GetVisitStatsFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetVisitStatsFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(GetVisitStatsRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
