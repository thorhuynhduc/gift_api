<?php

namespace App\Modules\Order\Track;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class TrackController extends Controller
{
    protected TrackFeature $feature;

    public function __construct()
    {
        $this->feature = app(TrackFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(TrackRequest $request, string $uuid): JsonResponse
    {
        $result = $this->feature->handle($request, $uuid);

        return $this->success($result);
    }
}
