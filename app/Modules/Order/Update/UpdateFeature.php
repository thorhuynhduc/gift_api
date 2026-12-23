<?php

namespace App\Modules\Order\Update;

use App\Services\ProductSizes;
use Core\Helpers\DateHelper;
use Core\Models\Order;
use Core\Models\Product;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id): Order
    {
        return DB::transaction(function () use ($request, $id) {
            $order = Order::findOrFail($id);

            $totalAmount = 0;
            $itemsData = [];

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);
                // Giữ size của dòng (admin form gửi lại key); mẫu không size như cũ
                $line = ProductSizes::line($product, $item['size'] ?? null);
                $unitPrice = $line['unit_price'];
                $subtotal = $unitPrice * $item['quantity'];

                $totalAmount += $subtotal;

                $itemsData[] = [
                    'product_id' => $item['product_id'],
                    'size' => $line['size'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
            }

            $order->update([
                'customer_name' => $request->customer_name,
                'customer_phone' => $request->customer_phone,
                'delivery_address' => $request->delivery_address,
                'delivery_time' => DateHelper::parseVnInput($request->delivery_time),
                'order_status' => $request->order_status,
                'payment_status' => $request->payment_status,
                'total_amount' => $totalAmount,
            ]);

            // Xóa các item cũ và tạo mới
            $order->orderItems()->delete();
            foreach ($itemsData as $itemData) {
                $order->orderItems()->create($itemData);
            }

            return $order->load('orderItems.product');
        });
    }
}
