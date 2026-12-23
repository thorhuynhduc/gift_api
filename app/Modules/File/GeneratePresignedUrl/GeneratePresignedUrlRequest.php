<?php

namespace App\Modules\File\GeneratePresignedUrl;

use Core\Http\Requests\FormRequest;

class GeneratePresignedUrlRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'for' => 'required|string',      // Upload file cho gi ?
            'files' => 'required|array',      // Tên file người dùng muốn upload
            'files.*' => 'required|string',      // Loại file (MIME type) - ví dụ: image/jpeg, application/pdf
        ];
    }
}
