<?php

namespace App\Modules\Order\FloristLink;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FloristLinkController extends Controller
{
    public function __invoke(Request $request, int $id, FloristLinkFeature $feature): JsonResponse
    {
        return $this->success($feature->handle($id, $request->boolean('rotate')));
    }
}
