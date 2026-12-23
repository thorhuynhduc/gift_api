<?php

namespace App\Modules\Auth\Register;

use Core\Models\User;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\Hash;

class RegisterFeature extends BaseFeatures
{
    public function handle($request): array
    {
        $user = User::create([
            'name'      => $request->name,
            'email'     => $request->email,
            'age'       => $request->age,
            'full_name' => $request->full_name,
            'address'   => $request->address,
            'phone'     => $request->phone,
            'image'     => $request->image,
            'password'  => Hash::make($request->password),
            'status'    => 'active',
        ]);

        $token = $user->createToken('authToken')->accessToken;

        return [
            'user'  => $user,
            'token' => $token,
        ];
    }
}
