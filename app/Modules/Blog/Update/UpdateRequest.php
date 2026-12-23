<?php

namespace App\Modules\Blog\Update;

use App\Services\BlogTranslationWriter;
use Core\Http\Requests\FormRequest;

class UpdateRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'sometimes|string',
        ] + BlogTranslationWriter::seoRules() + BlogTranslationWriter::translationRules();
    }
}
