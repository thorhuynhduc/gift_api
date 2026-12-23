<?php

namespace App\Modules\Auth\ResetPassword;

use Core\Transformers\BaseTransformer;
use Core\Utils\UniqueIdentity;
use Faker\Factory;
use Illuminate\Support\Carbon;

class ResetPasswordTransformer extends BaseTransformer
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
