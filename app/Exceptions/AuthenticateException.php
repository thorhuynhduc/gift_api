<?php

namespace App\Exceptions;

use App\Exceptions\BaseException;

class AuthenticateException extends BaseException
{
    public static function emailDecryptInvalid()
    {
        return self::code('errors.email_decrypt_invalid');
    }

    public static function invalidToken()
    {
        return self::code('errors.token_does_not_exist');
    }

    public static function invalidTokenExpired()
    {
        return self::code('errors.token_expired');
    }

    public static function passwordIncorrect()
    {
        return self::code('errors.password_incorrect', [], 422);
    }

    public static function passwordDifferentCurrent()
    {
        return self::code('errors.password_different_current', [], 422);
    }

    public static function passwordMismatch()
    {
        return self::code('errors.password_mismatch', [], 422);
    }

    public static function passwordIncorrectAndMismatch()
    {
        return self::code('errors.password_incorrect_and_mismatch', [], 422);
    }
}
