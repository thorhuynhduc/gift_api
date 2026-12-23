<?php

namespace App\Modules\Florist\Delete;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\Florist;
use Core\Services\BaseFeatures;
use Illuminate\Support\Facades\DB;

class DeleteFeature extends BaseFeatures
{
    public function handle(DeleteRequest $request, $id)
    {
        $florist = Florist::findOrFail($id);

        // Không cho xoá thợ đang giữ đơn: xoá là mất dấu ai đang làm bó hoa đó.
        // Muốn ngừng dùng thì đặt status = inactive, thợ sẽ không được mời nữa.
        $dangGiu = DB::table('orders')
            ->where('florist_id', $florist->id)
            ->whereIn('order_status', ['assigned', 'preparing', 'delivering'])
            ->count();

        throw_if(
            $dangGiu > 0,
            BusinessException::class,
            'Thợ này đang giữ '.$dangGiu.' đơn chưa xong. Hãy chuyển đơn cho người khác, hoặc đổi trạng thái thợ thành "Tắt" thay vì xoá.',
            ExceptionCode::BAD_REQUEST
        );

        // Đơn đã xong thì giữ lịch sử: gỡ liên kết thay vì để id treo.
        DB::table('orders')->where('florist_id', $florist->id)->update(['florist_id' => null]);
        DB::table('order_florist_offers')->where('florist_id', $florist->id)->delete();
        $florist->categories()->detach();
        $florist->materials()->detach();

        return $florist->delete();
    }
}
