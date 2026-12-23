<?php

namespace App\Modules\FloristOrder\View;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ViewController extends Controller
{
    public function __invoke(string $token, ViewFeature $feature): JsonResponse
    {
        // Token luôn 40 ký tự chữ-số; chuỗi khác khỏi chạm DB
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token), 404);

        return $this->success($feature->handle($token));
    }
}
