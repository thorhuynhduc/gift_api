<?php

namespace App\Modules\FloristOrder\Claim;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ClaimController extends Controller
{
    protected ClaimFeature $feature;

    public function __construct()
    {
        $this->feature = app(ClaimFeature::class);
    }

    public function __invoke(ClaimRequest $request, string $token): JsonResponse
    {
        return $this->success($this->feature->handle($token));
    }
}
