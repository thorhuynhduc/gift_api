<?php

namespace Core\Enums;

use Core\Enums\Enum;

class PaymentType extends Enum
{
    // <카드결제> paying credit card
    public const CREDIT_CARD = 1;

    // <가상계좌 이체> virtual account transfer
    public const ACCOUNT_TRANSFER = 2;

    // <카카오페이 결제> Kakao Pay payment

    public const KAKAO = 3;

    // <휴대폰 결제> mobile phone payment
    public const MOBILE_PHONE = 4;
}
