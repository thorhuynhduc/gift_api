<?php

namespace App\Modules\Order\Invoice;

use Core\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class InvoiceController extends Controller
{
    public function __invoke(InvoiceRequest $request, int $id, InvoiceFeature $feature): JsonResponse
    {
        return $this->success($feature->handle($id, $request->query('lang'), $request->user()?->name));
    }
}
