<?php

namespace App\Modules\Auth\ForgotPassword;

use Core\Http\Requests\FormRequest;

class ForgotPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => 'required|email|exists:users,email',
        ];
    }
}
