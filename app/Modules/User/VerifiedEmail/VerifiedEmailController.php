<?php

namespace App\Modules\User\VerifiedEmail;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class VerifiedEmailController extends Controller
{
    protected VerifiedEmailFeature $feature;

    public function __construct()
    {
        $this->feature = app(VerifiedEmailFeature::class);
    }

    /**
     * @param VerifiedEmailRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function __invoke(VerifiedEmailRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
