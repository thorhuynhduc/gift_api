<?php

namespace App\Modules\Product\AiRecipe;

use Core\Http\Requests\FormRequest;
use Illuminate\Validation\Rule;

class AiRecipeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // apply = áp đề xuất vào công thức thật · dismiss = bỏ qua đề xuất này
            'action' => ['required', Rule::in(['apply', 'dismiss'])],
        ];
    }
}
