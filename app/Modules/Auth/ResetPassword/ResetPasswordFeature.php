<?php

namespace App\Modules\Auth\ResetPassword;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ResetPasswordFeature extends BaseFeatures
{
    /**
     * @throws Throwable
     */
    public function handle(ResetPasswordRequest $request): mixed
    {
        $response =  Password::reset(
            $request->only('email', 'password', 'token'),
            function ($user) use ($request) {
                $user->password = Hash::make($request->get('password'));
                $user->save();
            }
        );

        if ($response == Password::PASSWORD_RESET) {
            return $response;
        }

        throw_if(
            true,
            BusinessException::class,
            __('business.auth.reset_password_fail'),
            ExceptionCode::RESET_PASSWORD_FAIL,
            Response::HTTP_INTERNAL_SERVER_ERROR
        );
    }
}
