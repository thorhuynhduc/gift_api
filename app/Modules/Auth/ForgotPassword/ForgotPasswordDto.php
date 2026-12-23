<?php

namespace App\Modules\Auth\ForgotPassword;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class ForgotPasswordDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
