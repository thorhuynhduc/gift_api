<?php

namespace Core\Enums;

use Illuminate\Validation\Rules\Enum;

class SubscriptionRuleValue extends Enum
{
    public const UNLIMITED = -1;
    public const DISABLE   = 0;
    public const ENABLE    = 1;
}
