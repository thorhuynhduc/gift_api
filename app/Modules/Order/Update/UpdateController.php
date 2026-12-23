<?php

namespace App\Modules\Order\Update;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UpdateController extends Controller
{
    protected UpdateFeature $feature;

    public function __construct()
    {
        $this->feature = app(UpdateFeature::class);
    }

    public function __invoke(UpdateRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
