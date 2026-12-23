<?php

namespace App\Modules\User\SendVerificationEmail;

use Core\Transformers\BaseTransformer;
use Core\Utils\UniqueIdentity;
use Faker\Factory;
use Illuminate\Support\Carbon;

class SendVerificationEmailTransformer extends BaseTransformer
{
    /**
     * @return array
     */
    public function data(): array
    {
        return [
            //
        ];
    }
}
