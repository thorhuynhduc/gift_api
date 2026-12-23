<?php

namespace App\Modules\User\ChangePassword;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class ChangePasswordDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
