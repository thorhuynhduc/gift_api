<?php

namespace App\Modules\User\SetPassword;

use Core\Http\Requests\FormRequest;

class SetPasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // `confirmed` = phải gửi kèm `password_confirmation` khớp nhau. Đặt hộ
            // người khác thì gõ sai một ký tự là khoá luôn tài khoản của họ mà
            // không ai biết, nên bắt nhập hai lần.
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'Chưa nhập mật khẩu mới',
            'password.min' => 'Mật khẩu phải từ 8 ký tự',
            'password.confirmed' => 'Hai lần nhập mật khẩu không giống nhau',
        ];
    }
}
