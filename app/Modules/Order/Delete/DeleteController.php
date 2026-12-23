<?php

namespace App\Modules\Order\Delete;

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
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
