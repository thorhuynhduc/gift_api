<?php

namespace App\Modules\Auth\Register;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class RegisterDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
