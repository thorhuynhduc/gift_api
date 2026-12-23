<?php

namespace App\Modules\File\Upload;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class UploadController extends Controller
{
    protected UploadFeature $feature;

    public function __construct()
    {
        $this->feature = app(UploadFeature::class);
    }

    /**
     * @throws Exception
     */
    public function __invoke(UploadRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
