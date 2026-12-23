<?php

namespace App\Modules\Notification\GetMyNotification;

use Core\Models\Notification;
use Core\Services\BaseFeatures;

class GetMyNotificationFeature extends BaseFeatures
{
    public function handle(GetMyNotificationRequest $request)
    {
        return Notification::where('user_id', auth()->id())->orderBy('created_at', 'desc')->get();
    }
}
