<?php

namespace App\Modules\Blog\Detail;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DetailController extends Controller
{
    protected DetailFeature $feature;

    public function __construct()
    {
        $this->feature = app(DetailFeature::class);
    }

    public function __invoke(DetailRequest $request, $slug): JsonResponse
    {
        return $this->success($this->feature->handle($request, $slug));
    }
}
