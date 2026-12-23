<?php

namespace App\Modules\Auth\Login;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class LoginDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
