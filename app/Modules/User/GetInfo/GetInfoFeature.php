<?php

namespace App\Modules\User\GetInfo;

use Core\Models\User;
use Core\Models\UserImage;
use Core\Services\BaseFeatures;

class GetInfoFeature extends BaseFeatures
{
    public function handle(GetInfoRequest $request)
    {
        $user = User::with('images')
            ->where('id', $request->user()->id)
            ->firstOrFail();

        $user->avatar = $user->images->first()?->url;

        return $user;
    }
}
