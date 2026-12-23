<?php

namespace App\Modules\Order\UpdateInfo;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UpdateInfoController extends Controller
{
    protected UpdateInfoFeature $feature;

    public function __construct()
    {
        $this->feature = app(UpdateInfoFeature::class);
    }

    public function __invoke(UpdateInfoRequest $request, $id): JsonResponse
    {
        return $this->success($this->feature->handle($request, $id));
    }
}
