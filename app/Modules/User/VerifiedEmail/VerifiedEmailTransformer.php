<?php

namespace App\Modules\User\VerifiedEmail;

use Core\Transformers\BaseTransformer;
use Core\Utils\UniqueIdentity;
use Faker\Factory;
use Illuminate\Support\Carbon;

class VerifiedEmailTransformer extends BaseTransformer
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
