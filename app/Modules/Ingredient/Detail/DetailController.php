<?php

namespace App\Modules\Ingredient\Detail;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class DetailController extends Controller
{
    protected DetailFeature $feature;

    public function __construct()
    {
        $this->feature = app(DetailFeature::class);
    }

    /**
     * @param DetailRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(DetailRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
