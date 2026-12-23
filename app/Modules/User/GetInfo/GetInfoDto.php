<?php

namespace App\Modules\User\GetInfo;

use Core\DataTransferObjects\Dto;
use Spatie\DataTransferObject\Attributes\MapTo;

class GetInfoDto extends Dto
{
    #[MapTo('user_id')]
    public int $userId;
}
