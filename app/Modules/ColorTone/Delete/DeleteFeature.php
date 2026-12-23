<?php

namespace App\Modules\ColorTone\Delete;

use Core\Models\ColorTone;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $entity = ColorTone::findOrFail($id);

        DB::table('color_tone_product')->where('color_tone_id', $entity->id)->delete();

        return $entity->delete();
    }
}
