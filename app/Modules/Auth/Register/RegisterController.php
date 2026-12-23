<?php

namespace App\Modules\Auth\Register;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class RegisterController extends Controller
{
    protected RegisterFeature $feature;

    public function __construct()
    {
        $this->feature = app(RegisterFeature::class);
    }

    /**
     * @param RegisterRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
