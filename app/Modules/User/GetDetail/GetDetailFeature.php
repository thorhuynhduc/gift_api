<?php

namespace App\Modules\User\GetDetail;

use Core\Models\User;
use Core\Services\BaseFeatures;

class GetDetailFeature extends BaseFeatures
{
    public function handle(GetDetailRequest $request, $id)
    {
        return User::with('images')->findOrFail($id);
    }
}
