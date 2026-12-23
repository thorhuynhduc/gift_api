<?php

namespace App\Modules\File\Upload;

use Core\Http\Requests\FormRequest;

class UploadRequest extends FormRequest
{
    /**
     * Trần dung lượng mỗi file, tính bằng KB.
     *
     * Bằng đúng `upload_max_filesize` của PHP trên server (100M). Quá mức này
     * PHP vứt file trước khi Laravel kịp chạy, khách chỉ thấy lỗi 413 khó hiểu —
     * chặn ở đây để trả về câu tiếng Việt tử tế.
     */
    public const MAX_KB = 102400;

    public function rules(): array
    {
        return [
            'files' => 'sometimes|array',
            'files.*' => 'file|max:'.self::MAX_KB,
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.max' => 'File quá lớn (tối đa '.(self::MAX_KB / 1024).'MB). Hãy nén video lại rồi tải lên.',
        ];
    }
}
