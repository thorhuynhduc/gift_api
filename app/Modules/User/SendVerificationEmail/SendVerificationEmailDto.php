<?php

namespace App\Modules\User\SendVerificationEmail;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class SendVerificationEmailDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
