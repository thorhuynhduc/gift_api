<?php

namespace App\Modules\User\ChangePassword;

use Core\Transformers\BaseTransformer;
use Core\Utils\UniqueIdentity;
use Faker\Factory;
use Illuminate\Support\Carbon;

class ChangePasswordTransformer extends BaseTransformer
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
