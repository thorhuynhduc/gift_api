<?php

namespace App\Modules\Ingredient\Delete;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class DeleteController extends Controller
{
    protected DeleteFeature $feature;

    public function __construct()
    {
        $this->feature = app(DeleteFeature::class);
    }

    /**
     * @param DeleteRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(DeleteRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
