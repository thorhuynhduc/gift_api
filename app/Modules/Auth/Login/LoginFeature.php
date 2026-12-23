<?php

namespace App\Modules\Auth\Login;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\User;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class LoginFeature extends BaseFeatures
{
    /**
     * @throws \Throwable
     */
    public function handle($request): array
    {
        $user = User::where('email', $request->email)->first();

        throw_if(
            !$user || !Hash::check($request->password, $user->password),
            BusinessException::class,
            __('business.auth.login_fail'),
            ExceptionCode::LOGIN_FAIL,
            Response::HTTP_UNAUTHORIZED
        );

        $token = $user->createToken('authToken')->accessToken;

        return [
            'user'  => $user,
            'token' => $token,
        ];
    }
}
