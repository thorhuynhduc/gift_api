<?php

namespace App\Modules\Notification\GetMyNotification;

use Core\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;

class GetMyNotificationController extends Controller
{
    protected GetMyNotificationFeature $feature;

    public function __construct()
    {
        $this->feature = app(GetMyNotificationFeature::class);
    }

    /**
     * @param GetMyNotificationRequest $request
     * @return JsonResponse
     * @throws Exception
     */
    public function __invoke(GetMyNotificationRequest $request): JsonResponse
    {
        $result = $this->feature->handle($request);

        return $this->success($result);
    }
}
