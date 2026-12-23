<?php

namespace App\Modules\User\SendVerificationEmail;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Throwable;

class SendVerificationEmailController extends Controller
{
    protected SendVerificationEmailFeature $feature;

    public function __construct()
    {
        $this->feature = app(SendVerificationEmailFeature::class);
    }

    /**
     * @param SendVerificationEmailRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function __invoke(SendVerificationEmailRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
