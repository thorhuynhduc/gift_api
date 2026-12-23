<?php

namespace App\Modules\Category\Export;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class ExportController extends Controller
{
    protected ExportFeature $feature;

    public function __construct()
    {
        $this->feature = app(ExportFeature::class);
    }

    /**
     * @param ExportRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(ExportRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
