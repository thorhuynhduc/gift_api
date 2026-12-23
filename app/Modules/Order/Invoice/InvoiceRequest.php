<?php

namespace App\Modules\Order\Invoice;

use Core\Http\Requests\FormRequest;

class InvoiceRequest extends FormRequest
{
    public function rules(): array
    {
        // `lang` sai không báo lỗi mà rơi về tiếng Việt (InvoiceFeature::lang)
        return ['lang' => 'nullable|string|max:5'];
    }
}
