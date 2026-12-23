<?php

namespace App\Modules\Transaction\Export;

use App\Modules\Transaction\Get\GetRequest;
use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ExportController extends Controller
{
    protected ExportFeature $feature;

    public function __construct()
    {
        $this->feature = app(ExportFeature::class);
    }

    public function __invoke(GetRequest $request): JsonResponse
    {
        return $this->feature->handle($request);
    }
}
