<?php

namespace App\Modules\Payment\PayPal;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayPalController extends Controller
{
    public function __construct(private PayPalFeature $feature) {}

    public function createOrder(string $uuid): JsonResponse
    {
        return $this->success($this->feature->createOrder($uuid));
    }

    public function capture(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate(['paypal_order_id' => 'required|string|max:64']);

        return $this->success($this->feature->capture($uuid, $data['paypal_order_id']));
    }
}
