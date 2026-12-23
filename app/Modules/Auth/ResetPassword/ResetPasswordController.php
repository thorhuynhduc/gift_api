<?php

namespace App\Modules\Auth\ResetPassword;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class ResetPasswordController extends Controller
{
    protected ResetPasswordFeature $feature;

    public function __construct()
    {
        $this->feature = app(ResetPasswordFeature::class);
    }

    /**
     * @param ResetPasswordRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function __invoke(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
