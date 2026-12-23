<?php

namespace App\Modules\User\UpdateNotification;

use Core\Models\User;
use Core\Services\BaseFeatures;

class UpdateNotificationFeature extends BaseFeatures
{
    public function handle(UpdateNotificationRequest $request, $id)
    {
        $entity = User::findOrFail($id);

        if (!is_null(request('is_allow_notification'))) {
            $entity->is_allow_notification = !(request('is_allow_notification') == 0 || !request('is_allow_notification'));
        }

        if (!is_null(request('role'))) {
            $entity->role = request('role');
        }

        if (!is_null(request('status'))) {
            $entity->status = request('status');
        }

        // Shift scheduling fields
        if (request()->has('shift_role'))        $entity->shift_role        = request('shift_role');
        if (request()->has('personality_type'))  $entity->personality_type  = request('personality_type');
        if (request()->has('sensitivity_level')) $entity->sensitivity_level = request('sensitivity_level');
        if (request()->has('attendance_score'))  $entity->attendance_score  = request('attendance_score');
        if (request()->has('available_days'))    $entity->available_days    = request('available_days');

        $entity->save();

        return $entity;
    }
}
