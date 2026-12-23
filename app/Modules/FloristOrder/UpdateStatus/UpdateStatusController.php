<?php

namespace App\Modules\FloristOrder\UpdateStatus;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UpdateStatusController extends Controller
{
    protected UpdateStatusFeature $feature;

    public function __construct()
    {
        $this->feature = app(UpdateStatusFeature::class);
    }

    public function __invoke(UpdateStatusRequest $request, string $token): JsonResponse
    {
        return $this->success($this->feature->handle($request, $token));
    }
}
