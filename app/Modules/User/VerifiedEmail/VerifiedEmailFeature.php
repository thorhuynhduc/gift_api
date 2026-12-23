<?php

namespace App\Modules\User\VerifiedEmail;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\User;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Auth\Events\Verified;
use Throwable;

class VerifiedEmailFeature extends BaseFeatures
{
    /**
     * @throws Throwable
     */
    public function handle(VerifiedEmailRequest $request)
    {
        $user = User::findOrFail($request->id);

        if (!URL::hasValidSignature($request)) {
            return response()->json(['message' => 'Invalid or expired verification link.'], 403);
        }

        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            event(new Verified($user));

            return [
                'status' => true
            ];
        }

        throw_if(
            true,
            BusinessException::class,
            __('business.auth.email_has_been_verified'),
            ExceptionCode::EMAIL_VERIFIED,
            Response::HTTP_OK
        );

        return true;
    }
}
