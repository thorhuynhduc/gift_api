<?php

namespace App\Modules\FlowerSource\Get;

use App\Services\RolePermissions;
use Core\Models\FlowerSource;
use Core\Http\Controllers\Controller;
use Illuminate\Http\Request;

class GetFlowerSourcesFeature extends Controller
{
    public function __invoke(Request $request)
    {
        $query = FlowerSource::withCount('ingredients');
        $admin = RolePermissions::isAdmin(auth('api')->user()?->role);
        if (! ($admin && $request->boolean('all'))) {
            $query->where('status', 'active');
        }

        $sources = $query
            ->orderBy('platform')
            ->orderBy('name')
            ->get();
        return $this->success($sources);
    }
}
