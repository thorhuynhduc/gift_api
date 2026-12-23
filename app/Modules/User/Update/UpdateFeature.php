<?php

namespace App\Modules\User\Update;

use Core\Models\User;
use Core\Models\UserImage;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $entity = User::findOrFail($id);

        $entity->name      = !empty(request('name')) ? request('name') : $entity->name;
        $entity->email     = !empty(request('email')) ? request('email') : $entity->email;
        $entity->full_name = !empty(request('full_name')) ? request('full_name') : $entity->full_name;
        $entity->address   = !empty(request('address')) ? request('address') : $entity->address;
        $entity->age       = !empty(request('age')) ? request('age') : $entity->age;
        $entity->phone     = !empty(request('phone')) ? request('phone') : $entity->phone;
        $entity->role      = !empty(request('role')) ? request('role') : $entity->role;
        $entity->status    = !empty(request('status')) ? request('status') : $entity->status;

        // Shift scheduling fields
        if (request()->has('shift_role'))        $entity->shift_role        = request('shift_role');
        if (request()->has('personality_type'))  $entity->personality_type  = request('personality_type');
        if (request()->has('sensitivity_level')) $entity->sensitivity_level = request('sensitivity_level');
        if (request()->has('attendance_score'))  $entity->attendance_score  = request('attendance_score');
        if (request()->has('available_days'))    $entity->available_days    = request('available_days');

        $entity->save();

        if ($request->get('images')) {
            UserImage::where('user_id', $entity->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (!UserImage::where('uuid', $image)->where('user_id', $entity->id)->exists()) {
                    UserImage::where('uuid', $image)->update(['user_id' => $entity->id]);
                }
            }
        }

        return $entity;
    }
}
