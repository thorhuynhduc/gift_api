<?php

namespace App\Modules\Setting\Get;

use Core\Models\Setting;
use Core\Services\BaseFeatures;
use Illuminate\Support\Collection;

class GetFeature extends BaseFeatures
{
    public function handle(GetRequest $request): Collection
    {
        $query = Setting::query();

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        } else {
            // Cac dong type bat dau bang `flag_` la co bat/tat tinh nang, khong
            // phai thong tin de hien ra cho khach. Endpoint nay CONG KHAI va
            // website dung no de dung cot "Lien he" — de lot vao la co in ra
            // man hinh mot dong "1" vo nghia (da xay ra that o footer 29/07).
            // Admin muon doc co thi goi kem ?type=flag_...
            $query->where('type', 'not like', 'flag\\_%');
        }

        if ($request->boolean('active_only')) {
            $query->where('status', 1);
        }

        return $query->orderBy('sort_order')->orderBy('id')->get();
    }
}
