<?php

namespace App\Modules\Florist\Update;

use Core\Models\Florist;
use Core\Services\BaseFeatures;

class UpdateFeature extends BaseFeatures
{
    public function handle(UpdateRequest $request, $id)
    {
        $florist = Florist::findOrFail($id);

        // `has()` chứ không phải `! empty()`: xoá trắng ô khoảng giá (về "không
        // giới hạn") và đặt 0 đều là giá trị falsy nhưng đều phải lưu được — đúng
        // bài học từ products.lead_days.
        foreach (['name', 'phone', 'note', 'status'] as $key) {
            if ($request->has($key)) {
                $florist->{$key} = $request->input($key) ?: ($key === 'status' ? 'active' : null);
            }
        }

        foreach (['min_amount', 'max_amount'] as $key) {
            if ($request->has($key)) {
                $value = $request->input($key);
                $florist->{$key} = ($value === '' || $value === null) ? null : (int) $value;
            }
        }

        $florist->save();

        // Mảng rỗng = "bỏ hết thế mạnh" (thợ nhận mọi đơn), khác hẳn với không
        // gửi field = "giữ nguyên". Phải dùng has() mới phân biệt được.
        if ($request->has('categories')) {
            $florist->categories()->sync($request->input('categories') ?: []);
        }

        if ($request->has('materials')) {
            $florist->materials()->sync($request->input('materials') ?: []);
        }

        return $florist->load(['categories:id,name', 'materials:id,name']);
    }
}
