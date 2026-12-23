<?php

namespace App\Enums;


use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Class NotificationType
 * @package App\Enums
 */
enum NotificationType
{
    const MESSAGE = 'notification_message';
    const REMINDER = 'notification_reminder';
    const CATCH_UP_FREQUENCY = 'notification_catch_up_frequency';
    const BIRTHDAY = 'notification_birthday';
    const PRE_MEETING = 'notification_pre_meeting';
}
