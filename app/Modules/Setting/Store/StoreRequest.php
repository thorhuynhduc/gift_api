<?php

namespace App\Modules\Setting\Store;

use App\Modules\Setting\Update\UpdateRequest;
use App\Services\SeasonTheme;
use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        $type = $this->input('type');

        // Các dòng số (thời gian đặt trước, bảng giá ship) đã do migration tạo sẵn;
        // ở đây chỉ chặn tạo thêm bản trùng type — có hai dòng cùng type thì
        // LeadTimeHelper / ShippingService đọc trúng dòng nào là hên xui.
        // Giao diện mùa lễ: chỉ một dòng (migration tạo sẵn), value là JSON đúng cấu trúc
        if ($type === SeasonTheme::TYPE) {
            return ['type' => ['required', 'string', 'unique:settings,type']] + UpdateRequest::seasonThemeRules();
        }

        $numericMax = UpdateRequest::numericMax();
        if (is_string($type) && array_key_exists($type, $numericMax)) {
            $max = $numericMax[$type];

            return [
                'type' => ['required', 'string', 'unique:settings,type'],
                'value' => ['required', 'integer', 'min:0', 'max:'.$max],
            ];
        }

        return [
            'value' => 'required|string',
            'type' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'type.unique' => 'Cấu hình này đã có sẵn, hãy sửa dòng cũ thay vì tạo mới',
            'value.integer' => 'Giá trị phải là số nguyên',
            'value.min' => 'Giá trị không được nhỏ hơn 0',
            'value.max' => 'Giá trị vượt quá mức cho phép',
        ];
    }
}
