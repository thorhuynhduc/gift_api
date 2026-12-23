<?php

namespace App\Modules\Auth\ResetPassword;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class ResetPasswordDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
