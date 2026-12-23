<?php

namespace App\Modules\Ingredient\Update;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class UpdateController extends Controller
{
    protected UpdateFeature $feature;

    public function __construct()
    {
        $this->feature = app(UpdateFeature::class);
    }

    /**
     * @param UpdateRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(UpdateRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
