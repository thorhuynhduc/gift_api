<?php

namespace App\Modules\Transaction\Update;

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
        return $this->success($this->feature->handle($request, $id));
    }
}
