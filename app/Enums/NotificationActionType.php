<?php


namespace App\Enums;



enum NotificationActionType
{
    public const REMINDER = 'NEW_REMINDER';
    public const CATCH_UP_FREQUENCY = 'CATCH_UP_FREQUENCY';
    public const BIRTHDAY = 'REMINDER_BIRTHDAY';
    public const PRE_MEETING = 'REMINDER_PRE_MEETING';
}
