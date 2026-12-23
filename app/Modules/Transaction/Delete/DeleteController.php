<?php

namespace App\Modules\Transaction\Delete;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DeleteController extends Controller
{
    protected DeleteFeature $feature;

    public function __construct()
    {
        $this->feature = app(DeleteFeature::class);
    }

    public function __invoke(DeleteRequest $request, $id): JsonResponse
    {
        return $this->success($this->feature->handle($request, $id));
    }
}
