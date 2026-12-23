<?php

namespace App\Modules\Contact\Detail;

use Core\Models\Contact;
use Core\Services\BaseFeatures;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id)
    {
        return Contact::with('images')->where('id', $id)->firstOrFail();
    }
}
