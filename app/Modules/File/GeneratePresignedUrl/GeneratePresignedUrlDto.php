<?php

namespace App\Modules\File\GeneratePresignedUrl;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class GeneratePresignedUrlDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
