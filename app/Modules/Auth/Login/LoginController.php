<?php

namespace App\Modules\Auth\Login;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class LoginController extends Controller
{
    protected LoginFeature $feature;

    public function __construct()
    {
        $this->feature = app(LoginFeature::class);
    }

    /**
     * @param LoginRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function __invoke(LoginRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
