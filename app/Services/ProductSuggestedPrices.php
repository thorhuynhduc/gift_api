<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Nạp công thức + giá nguyên liệu từ DB rồi gọi SuggestedPrice::calculate() cho
 * từng sản phẩm. Tính NGAY LÚC XEM, không lưu: giá nguyên liệu hay công thức vừa
 * đổi thì lần xem sau đã ra số mới. 463 sản phẩm × vài nguyên liệu = 3 query.
 */
class ProductSuggestedPrices
{
    /**
     * @param  int[]|null  $productIds  null = mọi sản phẩm chưa xoá
     * @return array<int, array> theo product_id
     */
    public static function forProducts(?array $productIds = null): array
    {
        $q = DB::table('products')->whereNull('deleted_at');
        if ($productIds !== null) {
            $q->whereIn('id', $productIds);
        }
        $products = $q->orderBy('id')->get(['id', 'name', 'price', 'is_sellable', 'price_auto', 'complex_wrap', 'hidden_reason']);

        // LEFT JOIN: công thức trỏ tới nguyên liệu đã xoá vẫn hiện ra là "thiếu giá"
        $lines = DB::table('product_ingredients as pi')
            ->leftJoin('ingredients as i', 'i.id', '=', 'pi.ingredient_id')
            ->whereIn('pi.product_id', $products->pluck('id'))
            ->orderBy('pi.id')
            ->get(['pi.product_id', 'pi.ingredient_id', 'pi.quantity', 'i.id as ing_id', 'i.name', 'i.price', 'i.kind', 'i.is_fragile', 'i.wastage_percent', 'i.is_container', 'i.in_stock'])
            ->groupBy('product_id');

        // Phụ kiện tự cộng theo danh mục: mẫu nhiều danh mục lấy số lớn nhất
        $phuKienDanhMuc = DB::table('category_product as cp')
            ->join('categories as c', 'c.id', '=', 'cp.category_id')
            ->whereIn('cp.product_id', $products->pluck('id'))
            ->groupBy('cp.product_id')
            ->selectRaw('cp.product_id, MAX(c.accessory_cost) as cost')
            ->pluck('cost', 'product_id');

        $cfg = PricingConfig::get();
        $out = [];

        foreach ($products as $p) {
            $recipe = ($lines[$p->id] ?? collect())->map(fn ($l) => [
                'ingredient_id' => (int) $l->ingredient_id,
                'name' => $l->ing_id ? (string) $l->name : 'Nguyên liệu #'.$l->ingredient_id.' (đã xoá)',
                'price' => $l->ing_id ? (int) $l->price : null,
                'quantity' => (int) $l->quantity,
                'kind' => $l->kind ?? SuggestedPrice::KIND_FLOWER,
                'is_fragile' => (bool) $l->is_fragile,
                'wastage_percent' => $l->wastage_percent === null ? null : (int) $l->wastage_percent,
                'is_container' => (bool) $l->is_container,
                // Nguyên liệu đã xoá không tính là hết hàng (đã thành "thiếu giá")
                'in_stock' => $l->ing_id === null || (bool) $l->in_stock,
            ])->values()->all();

            $r = SuggestedPrice::calculate($recipe, $cfg, [
                'category_accessory' => (int) ($phuKienDanhMuc[$p->id] ?? 0),
                'complex_wrap' => (bool) $p->complex_wrap,
            ]);
            $giaGoc = (int) $p->price;
            $giaBan = PriceRaise::apply($giaGoc);

            $row = [
                'product_id' => (int) $p->id,
                'name' => $p->name,
                'is_sellable' => (int) $p->is_sellable,
                'price_auto' => (bool) $p->price_auto,
                'complex_wrap' => (bool) $p->complex_wrap,
                'hidden_reason' => $p->hidden_reason,
                'base_price' => $giaGoc,
                'current_price' => $giaBan,
                'has_price' => $giaGoc >= PriceRaise::GIA_TAM,
                'recipe' => $recipe,
                // Tên các loài hoa đang hết hàng trong công thức — RecipePriceSync tự ẩn mẫu theo cột này
                'out_of_stock' => array_values(array_unique(array_column(
                    array_filter($recipe, fn ($l) => ! $l['in_stock']), 'name'
                ))),
            ] + $r;

            if ($r['status'] === SuggestedPrice::STATUS_OK) {
                $deXuat = $r['suggested_price'];
                $goc = PriceRaise::baseFor($deXuat);
                $row['diff'] = $deXuat - $giaBan;
                // Giá tạm (< 1.000₫, mẫu chưa nhập giá) thì % chênh lệch vô nghĩa
                $row['diff_percent'] = $giaGoc >= PriceRaise::GIA_TAM ? round(($deXuat - $giaBan) * 100 / $giaBan, 1) : null;
                $row['below_suggested'] = $giaBan < $deXuat;
                // Áp dụng sẽ ghi giá gốc này; khách trả apply(gốc) — có thể nhỉnh hơn đề xuất vì khoảng hở của bậc
                $row['apply_base_price'] = $goc;
                $row['apply_sell_price'] = PriceRaise::apply($goc);
            }

            $out[$p->id] = $row;
        }

        return $out;
    }
}
