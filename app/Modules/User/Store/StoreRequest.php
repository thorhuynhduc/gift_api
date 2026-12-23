<?php

namespace App\Modules\User\Store;

use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Vai trò: admin (toàn quyền) | bien_tap (biên tập sản phẩm) — App\Services\RolePermissions
            'role' => ['nullable', \Illuminate\Validation\Rule::in(\App\Services\RolePermissions::ROLES)],
        ];
    }
}
