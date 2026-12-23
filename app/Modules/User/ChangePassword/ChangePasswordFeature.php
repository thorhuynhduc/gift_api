<?php

namespace App\Modules\User\ChangePassword;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\User;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Throwable;

class ChangePasswordFeature extends BaseFeatures
{
    /**
     * @throws Throwable
     */
    public function handle(ChangePasswordRequest $request): bool
    {
        /**
         * @var User $user
         */
        $user = Auth::user();

        if (Hash::check($request->get('current_password'), $user->password)) {
            return $user->update([
                'password' => Hash::make($request->get('new_password')),
            ]);
        }

        throw_if(
            true,
            BusinessException::class,
            __('business.auth.wrong_password'),
            ExceptionCode::WRONG_PASSWORD
        );
    }
}
