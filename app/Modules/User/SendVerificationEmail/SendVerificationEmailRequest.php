<?php

namespace App\Modules\User\SendVerificationEmail;

use Core\Http\Requests\FormRequest;

class SendVerificationEmailRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            //
        ];
    }
}
