<?php

namespace App\Modules\Ingredient\Detail;

use App\Services\RolePermissions;
use Core\Models\Ingredient;
use Core\Services\BaseFeatures;
use Illuminate\Database\Eloquent\Model;

class DetailFeature extends BaseFeatures
{
    public function handle(DetailRequest $request, $id): Model|Ingredient
    {
        $admin = RolePermissions::isAdmin(auth('api')->user()?->role);
        $ingredient = Ingredient::with($admin ? ['images', 'flowerSource'] : ['images'])->where('id', $id)->firstOrFail();

        return $admin ? $ingredient->makeVisible(['flower_source_id', 'last_updated_at']) : $ingredient;
    }
}
