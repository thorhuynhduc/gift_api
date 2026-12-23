<?php

namespace App\Modules\FloristOrder\Decline;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DeclineController extends Controller
{
    protected DeclineFeature $feature;

    public function __construct()
    {
        $this->feature = app(DeclineFeature::class);
    }

    public function __invoke(DeclineRequest $request, string $token): JsonResponse
    {
        return $this->success($this->feature->handle($token));
    }
}
