<?php

namespace App\Modules\User\ChangePassword;

use Core\Http\Requests\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => 'required',
            'new_password'     => 'required|min:8|confirmed',
        ];
    }
}
