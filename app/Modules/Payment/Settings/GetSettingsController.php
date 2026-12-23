<?php

namespace App\Modules\Payment\Settings;

use Core\Http\Controllers\Controller;
use Core\Models\PaymentSetting;
use Illuminate\Http\JsonResponse;

class GetSettingsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $stored = PaymentSetting::whereIn('key', PaymentSetting::KEYS)->pluck('value', 'key');

        $data = [];
        foreach (PaymentSetting::KEYS as $key) {
            $data[$key] = $stored[$key] ?? config('payos.'.$key);
        }

        return $this->success($data);
    }
}
