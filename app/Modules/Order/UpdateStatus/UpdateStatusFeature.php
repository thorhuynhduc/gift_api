<?php

namespace App\Modules\Order\UpdateStatus;

use Core\Models\Order;
use Core\Services\BaseFeatures;

class UpdateStatusFeature extends BaseFeatures
{
    public function handle(UpdateStatusRequest $request, $id): Order
    {
        $order = Order::findOrFail($id);
        $order->order_status = $request->input('order_status');

        if ($request->filled('payment_status')) {
            $order->payment_status = $request->input('payment_status');
        }

        $order->save();

        return $order->load('orderItems.product');
    }
}
