<?php

namespace App\Modules\Payment\Settings;

use Core\Http\Controllers\Controller;
use Core\Models\PaymentSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpdateSettingsController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        foreach (PaymentSetting::KEYS as $key) {
            if ($request->has($key)) {
                PaymentSetting::updateOrCreate(['key' => $key], ['value' => $request->input($key)]);
            }
        }

        $data = [];
        foreach (PaymentSetting::KEYS as $key) {
            $data[$key] = PaymentSetting::value($key, config('payos.'.$key));
        }

        return $this->success($data);
    }
}
