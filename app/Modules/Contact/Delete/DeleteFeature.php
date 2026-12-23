<?php

namespace App\Modules\Contact\Delete;

use Core\Models\Contact;
use Core\Services\BaseFeatures;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = Contact::findOrFail($id);

        return $entity->delete();
    }
}
