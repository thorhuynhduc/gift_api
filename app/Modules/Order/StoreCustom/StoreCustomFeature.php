<?php

namespace App\Modules\Order\StoreCustom;

use Core\Helpers\DateHelper;
use Core\Models\Ingredient;
use Core\Models\Order;
use Core\Models\OrderImage;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class StoreCustomFeature extends BaseFeatures
{
    public function handle(StoreCustomRequest $request): Order
    {
        return DB::transaction(function () use ($request) {
            $totalAmount = (float) $request->input('total_amount');
            $depositAmount = min((float) ($request->input('deposit_amount') ?? 0), $totalAmount);

            $order = Order::create([
                'uuid' => (string) Uuid::uuid4(),
                'customer_name' => $request->input('customer_name'),
                'customer_phone' => $request->input('customer_phone'),
                'delivery_address' => $request->input('delivery_address'),
                'delivery_time' => DateHelper::parseVnInput($request->input('delivery_time')),
                'total_amount' => $totalAmount,
                'deposit_amount' => $depositAmount,
                'bouquet_quantity' => (int) $request->input('bouquet_quantity', 1),
                'order_status' => 'new',
                'payment_status' => $request->input('payment_status', 'unpaid'),
                'created_by' => 'Custom',
                'note' => $request->input('note'),
            ]);

            foreach ($request->input('items') as $item) {
                $name = trim($item['name']);

                // Loại hoa mới chưa có trong kho → tự tạo để lần sau gợi ý trong dropdown
                Ingredient::firstOrCreate(
                    ['name' => $name],
                    ['uuid' => (string) Uuid::uuid4(), 'unit' => $item['unit'] ?? 'bông', 'status' => 'active']
                );

                $order->orderItems()->create([
                    'product_id' => null,
                    'name' => $name,
                    'quantity' => (int) $item['quantity'],
                    'unit_price' => 0,
                    'subtotal' => 0,
                ]);
            }

            foreach ($request->input('images', []) as $uuid) {
                OrderImage::where('uuid', $uuid)->update(['order_id' => $order->id]);
            }

            return $order->load('orderItems', 'images');
        });
    }
}
