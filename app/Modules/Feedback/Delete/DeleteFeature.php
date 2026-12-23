<?php

namespace App\Modules\Feedback\Delete;

use Core\Models\Feedback;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        return (bool)Feedback::findOrFail($id)->delete();
    }
}
