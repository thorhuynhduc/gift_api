<?php

namespace App\Modules\Report\GetFinanceReport;

use Core\Http\Requests\FormRequest;

class GetFinanceReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'months' => 'nullable|integer|min:3|max:24',
        ];
    }
}
