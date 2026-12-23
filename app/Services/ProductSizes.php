<?php

namespace App\Services;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\Product;
use Illuminate\Support\Str;

/**
 * Bảng size của sản phẩm (cột JSON `products.sizes`) — chủ yếu cho cây thông/tùng Noel.
 *
 * Mỗi dòng: `{key, name, dimension, note, extra_price}`. Giá GỐC của size = `products.price`
 * + `extra_price`; giá BÁN = PriceRaise::apply(giá gốc của size), tức tăng giá dịp lễ áp
 * lên cả phụ thu, giống mọi sản phẩm. `key` cố định để giỏ hàng / đơn trỏ đúng size kể cả
 * khi admin đổi tên size. Khoá phụ thu tên `extra_price` để vai trò biên tập tự bị ẩn như
 * mọi khoá giá (RolePermissions, mẫu `/price/i`).
 */
class ProductSizes
{
    public const MAX = 10;

    /**
     * Chuẩn hoá dữ liệu form. Dòng không tên bị bỏ; không còn dòng nào → null (mẫu không size).
     * `$keepExtraPrice` (vai trò không phải admin): phụ thu lấy theo key từ `$old`, size mới = 0.
     */
    public static function normalize(?array $rows, ?array $old = null, bool $keepExtraPrice = false): ?array
    {
        $oldPrice = collect($old ?? [])->filter(fn ($r) => isset($r['key']))
            ->mapWithKeys(fn ($r) => [$r['key'] => (int) ($r['extra_price'] ?? 0)]);

        $out = [];
        $keys = [];
        foreach (array_slice($rows ?? [], 0, self::MAX) as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $key = trim((string) ($row['key'] ?? ''));
            if ($key === '' || in_array($key, $keys, true)) {
                do {
                    $key = Str::lower(Str::random(6));
                } while (in_array($key, $keys, true));
            }
            $keys[] = $key;

            $out[] = [
                'key' => $key,
                'name' => mb_substr($name, 0, 50),
                'dimension' => self::text($row['dimension'] ?? null, 100),
                'note' => self::text($row['note'] ?? null, 200),
                'extra_price' => $keepExtraPrice
                    ? (int) ($oldPrice[$key] ?? 0)
                    : max(0, (int) ($row['extra_price'] ?? 0)),
            ];
        }

        return $out ?: null;
    }

    public static function find(Product $product, ?string $key): ?array
    {
        if ($key === null || $key === '') {
            return null;
        }

        return collect($product->sizes ?? [])->firstWhere('key', $key);
    }

    /** Giá bán của một size (đã qua PriceRaise). */
    public static function salePrice(Product $product, array $size): int
    {
        return PriceRaise::apply((int) $product->price + (int) ($size['extra_price'] ?? 0));
    }

    /**
     * Giá + ảnh chụp size cho một dòng đơn. Mẫu không có size: y như trước (bỏ qua `$key`).
     * Mẫu có size mà không chọn / size đã bị xoá → lỗi, KHÔNG tự lấy size khác.
     *
     * @return array{unit_price: int, size: ?array, label: string}
     */
    public static function line(Product $product, ?string $key): array
    {
        if (empty($product->sizes)) {
            return ['unit_price' => PriceRaise::apply($product->price), 'size' => null, 'label' => $product->name];
        }

        $size = self::find($product, $key);
        throw_if(
            ! $size,
            BusinessException::class,
            ($key === null || $key === '')
                ? __('Vui lòng chọn size cho ":name".', ['name' => $product->tr('name')])
                : __('Size bạn chọn cho ":name" không còn, vui lòng chọn lại.', ['name' => $product->tr('name')]),
            ExceptionCode::BAD_REQUEST
        );

        return [
            'unit_price' => self::salePrice($product, $size),
            'size' => [
                'key' => $size['key'],
                'name' => $size['name'],
                'dimension' => $size['dimension'] ?? null,
                'extra_price' => (int) ($size['extra_price'] ?? 0),
            ],
            'label' => $product->name.' – Size '.$size['name'],
        ];
    }

    private static function text(mixed $v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
