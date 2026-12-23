<?php

namespace App\Modules\User\VerifiedEmail;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class VerifiedEmailDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
