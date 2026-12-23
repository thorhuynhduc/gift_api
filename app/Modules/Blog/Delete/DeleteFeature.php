<?php

namespace App\Modules\Blog\Delete;

use Core\Models\Blog;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id): bool
    {
        return (bool) Blog::findOrFail($id)->delete();
    }
}
