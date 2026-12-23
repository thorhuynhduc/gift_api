<?php

namespace App\Modules\Florist\ResendInvite;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use App\Services\FloristDispatcher;
use Core\Models\Order;
use Core\Services\BaseFeatures;

class ResendInviteFeature extends BaseFeatures
{
    public function __construct(private FloristDispatcher $dispatcher) {}

    public function handle(ResendInviteRequest $request, $id): array
    {
        $order = Order::findOrFail($id);

        throw_if(
            $order->florist_id !== null,
            BusinessException::class,
            'Đơn này đã có thợ nhận, mời lại không có tác dụng. Hãy gỡ thợ hiện tại trước nếu muốn mời lại.',
            ExceptionCode::BAD_REQUEST
        );

        return $this->dispatcher->moiNhanDon($order);
    }
}
