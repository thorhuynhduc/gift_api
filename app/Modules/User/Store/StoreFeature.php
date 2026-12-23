<?php

namespace App\Modules\User\Store;

use App\Notifications\VerifyEmailWithPassword;
use Core\Models\User;
use Core\Models\UserImage;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Hash;

class StoreFeature extends BaseFeatures
{
    public function handle(StoreRequest $request)
    {
        $initPassword = $this->generateInitPassword();

        $user = User::create([
            'name'          => request('name'),
            'email'         => request('email'),
            'full_name'     => request('full_name'),
            'address'       => request('address'),
            'age'           => request('age'),
            'phone'         => request('phone'),
            'role'          => request('role'),
            'password'      => Hash::make($initPassword),
            'init_password' => $initPassword,
            'status'        => 'active',
        ]);

        if ($request->get('images')) {
            UserImage::where('user_id', $user->id)->whereNotIn('uuid', $request->get('images'))->delete();

            foreach ($request->get('images') as $image) {
                if (!UserImage::where('uuid', $image)->where('user_id', $user->id)->exists()) {
                    UserImage::where('uuid', $image)->update(['user_id' => $user->id]);
                }
            }
        }

        // Gửi email xác minh kèm mật khẩu
        $user->notify(new VerifyEmailWithPassword($initPassword));

        return $user;
    }

    private function generateInitPassword($length = 12): string
    {
        $characters = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+';
        $password   = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $characters[random_int(0, strlen($characters) - 1)];
        }

        return $password;
    }
}
