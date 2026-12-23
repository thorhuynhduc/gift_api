<?php

namespace App\Enums;

enum ExceptionCode
{
    // auth [1000-1999]
    public const UNAUTHENTICATED                       = 1000;
    public const UNAUTHORIZED                          = 1001;
    public const REGISTER_EMAIL_UNIQUE                 = 1002;
    public const LOGIN_FAIL                            = 1003;
    public const WRONG_OTP                             = 1004;
    public const OTP_EXPIRED                           = 1005;
    public const EMAIL_OR_TOKEN_RESET_PASSWORD_INVALID = 1006;
    public const EMAIL_OR_OTP_INVALID                  = 1007;
    public const NOT_EXISTED                           = 1008;

    public const EMAIL_IS_VALID                = 1009;
    public const SEND_LINK_RESET_PASSWORD_FAIL = 1010;
    public const RESET_PASSWORD_FAIL           = 1011;
    public const EMAIL_VERIFIED                = 1012;
    public const WRONG_PASSWORD                = 1013;


    public const GROUP_ALREADY = 2000;
    // Limit
    public const LIMIT = 3000;
    // Request
    public const BAD_REQUEST = 4000;

    // Mã giảm giá [5000-5999]
    public const PROMO_NOT_FOUND     = 5000; // mã không tồn tại hoặc đã tắt
    public const PROMO_ALREADY_USED  = 5001; // số điện thoại này đã dùng mã rồi
    public const PROMO_FIRST_ONLY    = 5002; // mã chỉ dành cho khách mua lần đầu
    public const PROMO_CODE_LOCKED   = 5003; // mã riêng đã dùng rồi, không sửa/xoá được

    // Đặt cọc [5100-5199]
    public const DEPOSIT_NOT_ALLOWED = 5100; // đơn chưa đủ giá trị tối thiểu để cọc
}
