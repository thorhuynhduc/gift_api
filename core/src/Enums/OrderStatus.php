<?php

namespace Core\Enums;

use Illuminate\Validation\Rules\Enum;

class OrderStatus extends Enum
{
    public const WAITING  = 1;
    public const SUCCESS  = 2;
    public const FAILURE  = 3;
    public const CANCELED = 4;
    public const REFUNDED = 5;
}
