<?php

namespace App\Modules\User\UpdateNotification;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class UpdateNotificationController extends Controller
{
    protected UpdateNotificationFeature $feature;

    public function __construct()
    {
        $this->feature = app(UpdateNotificationFeature::class);
    }

    /**
     * @param UpdateNotificationRequest $request
     * @param $id
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(UpdateNotificationRequest $request, $id): JsonResponse
    {
        $result = $this->feature->handle($request, $id);

        return $this->success($result);
    }
}
