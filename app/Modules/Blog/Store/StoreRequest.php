<?php

namespace App\Modules\Blog\Store;

use App\Services\BlogTranslationWriter;
use Core\Http\Requests\FormRequest;

class StoreRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => 'required|string',
        ] + BlogTranslationWriter::seoRules() + BlogTranslationWriter::translationRules();
    }
}
