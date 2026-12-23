<?php

namespace App\Modules\Auth\ForgotPassword;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class ForgotPasswordController extends Controller
{
    protected ForgotPasswordFeature $feature;

    public function __construct()
    {
        $this->feature = app(ForgotPasswordFeature::class);
    }

    /**
     * @param ForgotPasswordRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function __invoke(ForgotPasswordRequest $request): JsonResponse
    {
        $response = $this->feature->handle($request);

        return $this->success($response);
    }
}
