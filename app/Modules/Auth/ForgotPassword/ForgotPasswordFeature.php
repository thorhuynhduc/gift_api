<?php

namespace App\Modules\Auth\ForgotPassword;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Password;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ForgotPasswordFeature extends BaseFeatures
{
    /**
     * @throws Throwable
     */
    public function handle(ForgotPasswordRequest $request): string
    {
        $response = Password::sendResetLink(
            $request->only('email')
        );

        if ($response == Password::RESET_LINK_SENT) {
            return $response;
        }

        throw_if(
            true,
            BusinessException::class,
            __('business.auth.send_link_reset_fail'),
            ExceptionCode::SEND_LINK_RESET_PASSWORD_FAIL,
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }
}
