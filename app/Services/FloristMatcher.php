<?php

namespace App\Services;

use Core\Models\Florist;
use Core\Models\Order;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Tìm những thợ phù hợp với một đơn, theo ba tiêu chí: danh mục, chất liệu và
 * giá trị đơn.
 *
 * Quy ước quan trọng: **tiêu chí để trống = không kén**. Thợ chưa tick danh mục
 * nào thì nhận mọi kiểu hoa; chưa đặt khoảng giá thì nhận mọi mức giá. Nếu làm
 * ngược lại (trống = không khớp gì) thì thợ mới tạo sẽ không bao giờ được mời và
 * không ai hiểu tại sao.
 */
class FloristMatcher
{
    /**
     * @return Collection<int, Florist> đã xếp thợ ít việc lên trước
     */
    public function forOrder(Order $order): Collection
    {
        $tieuChi = $this->tieuChiCuaDon($order);
        $tong = (int) round((float) $order->total_amount);

        $thoList = Florist::query()
            ->where('status', 'active')
            ->with(['categories:id', 'materials:id'])
            ->get();

        return $thoList
            ->filter(fn (Florist $tho) => $this->khop($tho, $tieuChi, $tong))
            // Ít việc lên trước: dù ai bấm nhận trước thì được, thứ tự này vẫn
            // quyết định ai nhận tin sớm hơn vài giây và giúp admin đọc danh sách.
            ->sortBy(fn (Florist $tho) => $tho->dangLamCount())
            ->values();
    }

    /** Vì sao một thợ KHÔNG khớp — để admin nhìn màn đơn hàng là hiểu ngay. */
    public function lyDoKhongKhop(Florist $tho, Order $order): array
    {
        $tieuChi = $this->tieuChiCuaDon($order);
        $tong = (int) round((float) $order->total_amount);
        $ly = [];

        if ($tho->status !== 'active') {
            $ly[] = 'Thợ đang tắt';
        }

        $catTho = $tho->categories->pluck('id')->all();
        if ($catTho && ! array_intersect($catTho, $tieuChi['categories'])) {
            $ly[] = 'Không khớp danh mục';
        }

        $matTho = $tho->materials->pluck('id')->all();
        if ($matTho && ! array_intersect($matTho, $tieuChi['materials'])) {
            $ly[] = 'Không khớp chất liệu';
        }

        if ($tho->min_amount !== null && $tong < $tho->min_amount) {
            $ly[] = 'Đơn nhỏ hơn mức tối thiểu của thợ';
        }

        if ($tho->max_amount !== null && $tong > $tho->max_amount) {
            $ly[] = 'Đơn lớn hơn mức tối đa của thợ';
        }

        return $ly;
    }

    private function khop(Florist $tho, array $tieuChi, int $tong): bool
    {
        $catTho = $tho->categories->pluck('id')->all();
        if ($catTho && ! array_intersect($catTho, $tieuChi['categories'])) {
            return false;
        }

        $matTho = $tho->materials->pluck('id')->all();
        if ($matTho && ! array_intersect($matTho, $tieuChi['materials'])) {
            return false;
        }

        if ($tho->min_amount !== null && $tong < $tho->min_amount) {
            return false;
        }

        if ($tho->max_amount !== null && $tong > $tho->max_amount) {
            return false;
        }

        return true;
    }

    /**
     * Gom danh mục + chất liệu của mọi sản phẩm trong đơn.
     *
     * Đơn custom (`order_items.product_id` NULL — đơn admin lên tay, xem gotcha
     * #6) không có sản phẩm nên không có danh mục: khi đó cả hai tập rỗng và mọi
     * thợ có tick tiêu chí đều bị loại, chỉ còn thợ "không kén" và nhóm dự phòng.
     * Đó là hành vi đúng — không đoán bừa kiểu hoa cho đơn không có sản phẩm.
     */
    private function tieuChiCuaDon(Order $order): array
    {
        $productIds = DB::table('order_items')
            ->where('order_id', $order->id)
            ->whereNotNull('product_id')
            ->pluck('product_id')
            ->all();

        if (! $productIds) {
            return ['categories' => [], 'materials' => []];
        }

        return [
            'categories' => DB::table('category_product')
                ->whereIn('product_id', $productIds)
                ->distinct()
                ->pluck('category_id')
                ->all(),
            'materials' => DB::table('products')
                ->whereIn('id', $productIds)
                ->whereNotNull('material_id')
                ->distinct()
                ->pluck('material_id')
                ->all(),
        ];
    }
}
