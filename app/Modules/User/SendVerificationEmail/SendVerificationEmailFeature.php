<?php

namespace App\Modules\User\SendVerificationEmail;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Services\BaseFeatures;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SendVerificationEmailFeature extends BaseFeatures
{
    /**
     * @throws Throwable
     */
    public function handle(SendVerificationEmailRequest $request): mixed
    {
        if (!$request->user()->hasVerifiedEmail()) {
            return $request->user()->sendEmailVerificationNotification();
        }

        throw_if(
            true,
            BusinessException::class,
            __('business.auth.email_has_been_verified'),
            ExceptionCode::EMAIL_VERIFIED,
            Response::HTTP_OK
        );
    }
}
