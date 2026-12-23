<?php

namespace App\Enums;

enum SocialType
{
    const GOOGLE   = 'google';
    const FACEBOOK = 'facebook';
    const APPLE    = 'apple';

    const LIST_SOCIAL = [
        self::APPLE,
        self::GOOGLE,
        self::FACEBOOK,
    ];
}
