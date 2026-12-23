<?php

namespace App\Modules\Report\GetNumberReport;

use App\Enums\OrderStatus;
use Core\Models\Category;
use Core\Models\Contact;
use Core\Models\Evaluate;
use Core\Models\Order;
use Core\Models\Product;
use Core\Models\User;
use Core\Services\BaseFeatures;

class GetNumberReportFeature extends BaseFeatures
{
    public function handle(GetNumberReportRequest $request): array
    {
        return [
            'products' => Product::count(),
            'categories' => Category::count(),
            // Không đếm đơn `pending_payment`: khách bỏ ngang ở màn PayOS thì
            // shop chưa có đơn nào cả, đếm vào là con số ở dashboard tự phồng.
            'orders' => Order::where('order_status', '!=', OrderStatus::PENDING_PAYMENT)->count(),
            'contacts' => Contact::count(),
            'evaluates' => Evaluate::count(),
            'users' => User::count(),
        ];
    }
}
