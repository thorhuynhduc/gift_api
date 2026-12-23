<?php

namespace App\Modules\Setting\Delete;

use Core\Models\Setting;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        return (bool) Setting::findOrFail($id)->delete();
    }
}
