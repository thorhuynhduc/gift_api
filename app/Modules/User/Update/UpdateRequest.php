<?php

namespace App\Modules\User\Update;

use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Vai trò: admin (toàn quyền) | bien_tap (biên tập sản phẩm) — App\Services\RolePermissions
            'role' => ['nullable', \Illuminate\Validation\Rule::in(\App\Services\RolePermissions::ROLES)],
        ];
    }
}
