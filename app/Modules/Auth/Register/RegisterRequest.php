<?php

namespace App\Modules\Auth\Register;

use Core\Http\Requests\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'      => 'required|string|max:255',
            'email'     => 'required|string|email|max:255|unique:users',
            'age'       => 'nullable|integer|min:0',
            'full_name' => 'nullable|string|max:255',
            'address'   => 'nullable|string|max:255',
            'phone'     => 'nullable|string|max:15',
            'image'     => 'nullable|string|max:255',
            'password'  => 'required|string|min:8|confirmed',
        ];
    }
}
