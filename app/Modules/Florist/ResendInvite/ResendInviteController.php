<?php

namespace App\Modules\Florist\ResendInvite;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ResendInviteController extends Controller
{
    protected ResendInviteFeature $feature;

    public function __construct()
    {
        $this->feature = app(ResendInviteFeature::class);
    }

    public function __invoke(ResendInviteRequest $request, $id): JsonResponse
    {
        return $this->success($this->feature->handle($request, $id));
    }
}
