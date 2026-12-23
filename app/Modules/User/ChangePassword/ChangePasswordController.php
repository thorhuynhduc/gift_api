<?php

namespace App\Modules\User\ChangePassword;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class ChangePasswordController extends Controller
{
    protected ChangePasswordFeature $feature;

    public function __construct()
    {
        $this->feature = app(ChangePasswordFeature::class);
    }

    /**
     * @param ChangePasswordRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function __invoke(ChangePasswordRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
