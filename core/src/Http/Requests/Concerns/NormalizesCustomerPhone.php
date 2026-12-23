<?php

namespace Core\Http\Requests\Concerns;

use Core\Helpers\PhoneHelper;

/**
 * Chuẩn hoá `customer_phone` trước khi validate (bỏ khoảng trắng/chấm/gạch,
 * "00" → "+"), để kiểm bằng PhoneHelper::REGEX và lưu DB dạng gọn.
 * Rule phải viết dạng MẢNG: `['required', 'regex:'.PhoneHelper::REGEX]` — regex
 * có dấu "|", viết chuỗi 'required|regex:…' Laravel sẽ cắt nhầm.
 */
trait NormalizesCustomerPhone
{
    protected function prepareForValidation(): void
    {
        if ($this->has('customer_phone')) {
            $this->merge(['customer_phone' => PhoneHelper::normalize($this->input('customer_phone'))]);
        }
    }
}
