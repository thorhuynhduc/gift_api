<?php

namespace App\Modules\Report\GetFinanceReport;

use Core\Models\Order;
use Core\Models\Transaction;
use Core\Services\BaseFeatures;
use Illuminate\Support\Carbon;

/**
 * Số liệu doanh số / thu / chi / lời lỗ theo từng tháng, cho biểu đồ ở Dashboard.
 *
 * Quy ước (chốt với chủ shop 28/07/2026):
 *
 *   doanh số = tiền ĐÃ NHẬN từ đơn hàng
 *              · đơn `paid`    → tính trọn `total_amount`
 *              · đơn `prepaid` → chỉ tính `deposit_amount`, phần còn lại chưa thu
 *              · đơn chưa thanh toán / huỷ / hoàn tiền → không tính
 *   thu      = doanh số + các khoản thu ghi tay ở màn Thu chi
 *   chi      = các khoản chi ghi tay ở màn Thu chi
 *   lời/lỗ   = thu − chi
 *
 * Lưu ý cho người sửa sau: nếu shop bắt đầu ghi tiền đơn hàng vào sổ Thu chi
 * thì số đó bị đếm HAI LẦN. Lúc ấy phải bỏ phần cộng doanh số vào `thu`.
 *
 * Mốc thời gian dùng giờ VN: đơn lưu `created_at` theo UTC, nếu gom tháng theo
 * UTC thì đơn đặt tối 31 rơi nhầm sang tháng sau.
 */
class GetFinanceReportFeature extends BaseFeatures
{
    private const TZ = 'Asia/Ho_Chi_Minh';

    public function handle(GetFinanceReportRequest $request): array
    {
        $months = min(24, max(3, (int) $request->input('months', 12)));

        $moc = Carbon::now(self::TZ)->startOfMonth()->subMonths($months - 1);
        $tu = $moc->copy()->utc();

        $doanhSo = $this->doanhSoTheoThang($tu);
        $soThuChi = $this->thuChiTheoThang($moc->copy()->toDateString());

        $series = [];
        foreach ($this->cacThang($moc, $months) as $thang) {
            $ds = $doanhSo[$thang] ?? 0;
            $thuTay = $soThuChi[$thang]['income'] ?? 0;
            $chi = $soThuChi[$thang]['expense'] ?? 0;
            $thu = $ds + $thuTay;

            $series[] = [
                'month' => $thang,                       // YYYY-MM
                'label' => 'T'.((int) substr($thang, 5)), // T7, T8...
                'revenue' => $ds,
                'income' => $thu,
                'expense' => $chi,
                'profit' => $thu - $chi,
            ];
        }

        return [
            'months' => $months,
            'series' => $series,
            'total' => [
                'revenue' => array_sum(array_column($series, 'revenue')),
                'income' => array_sum(array_column($series, 'income')),
                'expense' => array_sum(array_column($series, 'expense')),
                'profit' => array_sum(array_column($series, 'profit')),
            ],
        ];
    }

    /** @return string[] danh sách 'YYYY-MM' liên tiếp, kể cả tháng không có số liệu */
    private function cacThang(Carbon $moc, int $months): array
    {
        $out = [];
        for ($i = 0; $i < $months; $i++) {
            $out[] = $moc->copy()->addMonths($i)->format('Y-m');
        }

        return $out;
    }

    /** Tiền đã nhận từ đơn hàng, gom theo tháng (giờ VN). */
    private function doanhSoTheoThang(Carbon $tu): array
    {
        $tien = "CASE WHEN payment_status = 'prepaid' THEN deposit_amount ELSE total_amount END";
        // Cộng 7 giờ thay vì CONVERT_TZ: CONVERT_TZ trả NULL nếu server MySQL
        // chưa nạp bảng múi giờ, lúc đó cả biểu đồ sẽ trống mà không báo lỗi gì.
        $thang = "DATE_FORMAT(DATE_ADD(created_at, INTERVAL 7 HOUR), '%Y-%m')";

        return Order::query()
            ->whereIn('payment_status', ['paid', 'prepaid'])
            ->whereNotIn('order_status', ['cancelled', 'refunded'])
            ->where('created_at', '>=', $tu)
            ->selectRaw("$thang as thang, SUM($tien) as tong")
            ->groupBy('thang')
            ->pluck('tong', 'thang')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** Thu và chi ghi tay ở màn Thu chi, gom theo tháng của `occurred_at`. */
    private function thuChiTheoThang(string $tuNgay): array
    {
        $rows = Transaction::query()
            ->where('occurred_at', '>=', $tuNgay)
            ->selectRaw("DATE_FORMAT(occurred_at, '%Y-%m') as thang, type, SUM(amount) as tong")
            ->groupBy('thang', 'type')
            ->get();

        $out = [];
        foreach ($rows as $r) {
            $out[$r->thang][$r->type] = (int) $r->tong;
        }

        return $out;
    }
}
