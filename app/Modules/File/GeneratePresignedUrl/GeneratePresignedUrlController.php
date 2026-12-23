<?php

namespace App\Modules\File\GeneratePresignedUrl;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GeneratePresignedUrlController extends Controller
{
    protected GeneratePresignedUrlFeature $feature;

    public function __construct()
    {
        $this->feature = app(GeneratePresignedUrlFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(GeneratePresignedUrlRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
