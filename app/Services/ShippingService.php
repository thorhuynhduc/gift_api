<?php

namespace App\Services;

use Core\Models\Product;
use Core\Models\Setting;
use Throwable;

/**
 * Phí giao hàng cho đơn đặt qua website — TÍNH THEO KM.
 *
 * Công thức (lấy theo giá giao hàng Xanh SM Express rồi cộng thêm %):
 *
 *   km tính tiền = làm tròn LÊN quãng đường thực tế (km)
 *   gốc          = base_fee + max(0, km tính tiền − base_km) × per_km
 *   phí          = làm tròn LÊN tới 1.000₫ của  gốc × (100 + markup_percent) / 100
 *
 * Ví dụ mặc định (14.000₫ / 2 km đầu, 5.000₫ mỗi km, +20%):
 *   2,15 km → tính 3 km → (14.000 + 5.000) × 1,2 = 22.800 → 23.000₫
 *
 * Bốn con số + phí dự phòng nằm ở bảng `settings` (admin sửa ở /settings) để
 * Xanh SM đổi giá thì chủ shop tự cập nhật, không phải deploy. Type cố ý KHÔNG
 * mang tiền tố `flag_`: GET /settings công khai loại mọi `flag_*`, mà website
 * cần đọc bảng giá để hiển thị cho khách.
 *
 * Quãng đường lấy từ VietmapService. Không lấy được (Vietmap lỗi, địa chỉ khách
 * gõ không tra ra) thì thu `fallback_fee` và đơn không có `delivery_distance_km`
 * — admin nhìn vào là biết đơn đó cần kiểm tra lại phí. KHÔNG chặn khách đặt.
 *
 * FE chỉ hiển thị; con số thật luôn tính lại ở đây (Checkout/Store).
 *
 * Trước khi tính theo km: mọi đơn thu phí cố định (bỏ miễn phí ship từ 22/10/2026,
 * 35.000₫ từ 23/10/2026). Phí dự phòng giữ đúng 35.000₫ đó để đơn không đo được km
 * không rẻ hơn trước.
 *
 * GIAO BẰNG Ô TÔ (từ 11/12/2026): kệ hoa / bó lớn xe máy không chở được. Tạm tính
 * (giá bán, TRƯỚC mã giảm giá) ≥ `shipping_car_threshold` → dùng bảng giá ô tô
 * `shipping_car_*` (cùng công thức) và đo km theo đường ô tô. Mức = 0 là tắt.
 *   Ví dụ mặc định (25.000₫ / 2 km đầu, 8.000₫ mỗi km, +20%):
 *   5 km → (25.000 + 3 × 8.000) × 1,2 = 58.800 → 59.000₫
 */
class ShippingService
{
    public const VEHICLE_MOTORCYCLE = 'motorcycle';

    public const VEHICLE_CAR = 'car';

    public const TYPE_CAR_THRESHOLD = 'shipping_car_threshold';

    public const TYPE_CAR_BASE_FEE = 'shipping_car_base_fee';

    public const TYPE_CAR_BASE_KM = 'shipping_car_base_km';

    public const TYPE_CAR_PER_KM = 'shipping_car_per_km';

    public const TYPE_CAR_MARKUP = 'shipping_car_markup_percent';

    public const TYPE_CAR_FALLBACK = 'shipping_car_fallback_fee';

    public const TYPE_BASE_FEE = 'shipping_base_fee';

    public const TYPE_BASE_KM = 'shipping_base_km';

    public const TYPE_PER_KM = 'shipping_per_km';

    public const TYPE_MARKUP = 'shipping_markup_percent';

    public const TYPE_FALLBACK = 'shipping_fallback_fee';

    /** Mặc định khi thiếu dòng settings — khớp bảng giá chủ shop chốt 22/10/2026. */
    public const DEFAULTS = [
        self::TYPE_BASE_FEE => 14_000,
        self::TYPE_BASE_KM => 2,
        self::TYPE_PER_KM => 5_000,
        self::TYPE_MARKUP => 20,
        self::TYPE_FALLBACK => 35_000,
        // Ô tô — mức 0 = tắt (deploy xong không đổi gì cho tới khi chủ shop nhập mức)
        self::TYPE_CAR_THRESHOLD => 0,
        self::TYPE_CAR_BASE_FEE => 25_000,
        self::TYPE_CAR_BASE_KM => 2,
        self::TYPE_CAR_PER_KM => 8_000,
        self::TYPE_CAR_MARKUP => 20,
        self::TYPE_CAR_FALLBACK => 60_000,
    ];

    /** Trần cho từng ô, chặn gõ nhầm thêm số 0 (vd 500.000₫/km). */
    public const MAX = [
        self::TYPE_BASE_FEE => 500_000,
        self::TYPE_BASE_KM => 50,
        self::TYPE_PER_KM => 100_000,
        self::TYPE_MARKUP => 200,
        self::TYPE_FALLBACK => 500_000,
        self::TYPE_CAR_THRESHOLD => 100_000_000,
        self::TYPE_CAR_BASE_FEE => 1_000_000,
        self::TYPE_CAR_BASE_KM => 50,
        self::TYPE_CAR_PER_KM => 200_000,
        self::TYPE_CAR_MARKUP => 200,
        self::TYPE_CAR_FALLBACK => 1_000_000,
    ];

    /** Khoá bảng giá theo loại xe: [mở cửa, km mở cửa, mỗi km, % cộng, dự phòng]. */
    private const KEYS = [
        self::VEHICLE_MOTORCYCLE => [self::TYPE_BASE_FEE, self::TYPE_BASE_KM, self::TYPE_PER_KM, self::TYPE_MARKUP, self::TYPE_FALLBACK],
        self::VEHICLE_CAR => [self::TYPE_CAR_BASE_FEE, self::TYPE_CAR_BASE_KM, self::TYPE_CAR_PER_KM, self::TYPE_CAR_MARKUP, self::TYPE_CAR_FALLBACK],
    ];

    /** Làm tròn phí lên bội số này (đồng). */
    private const ROUND_TO = 1_000;

    /** Nhớ trong một request: báo giá + checkout đọc lại nhiều lần. */
    private static ?array $cache = null;

    public function __construct(private VietmapService $maps) {}

    /**
     * Báo giá ship cho một địa chỉ.
     *
     * `$placeId` là `ref_id` Vietmap khi khách chọn từ gợi ý (chính xác nhất). Không có thì
     * tra theo chữ khách gõ.
     *
     * `$subtotal` = tạm tính giá bán trước giảm giá (xem cartSubtotal) — quyết định xe máy hay ô tô.
     *
     * @return array{distance_km: ?float, fee: int, estimated: bool, vehicle: string, car_threshold: int}
     *                                                                                                    estimated = true nghĩa là không đo được km, đang thu phí dự phòng
     */
    public function quote(?string $placeId, ?string $address, int $subtotal = 0): array
    {
        $xe = self::vehicleFor($subtotal);
        // Đơn ô tô ép đường ô tô; đơn thường để null → VietmapService theo VIETMAP_VEHICLE như cũ
        $km = $this->maps->distanceKm($placeId, $address, $xe === self::VEHICLE_CAR ? self::VEHICLE_CAR : null);

        return [
            'distance_km' => $km,
            'fee' => self::feeForDistance($km, $xe),
            'estimated' => $km === null,
            'vehicle' => $xe,
            'car_threshold' => self::pricing()[self::TYPE_CAR_THRESHOLD],
        ];
    }

    /** Tạm tính ≥ mức admin đặt (và mức > 0) → giao bằng ô tô. */
    public static function vehicleFor(int $subtotal): string
    {
        $muc = self::pricing()[self::TYPE_CAR_THRESHOLD];

        return $muc > 0 && $subtotal >= $muc ? self::VEHICLE_CAR : self::VEHICLE_MOTORCYCLE;
    }

    /**
     * Tạm tính giỏ theo giá bán trong DB (giống Checkout, gồm tăng giá + size).
     * Dòng lỗi (sản phẩm đã xoá, size sai) bị bỏ qua: đây chỉ để chọn loại xe,
     * còn Checkout tự chặn dòng lỗi với thông báo riêng.
     *
     * @param  array<int, array{product_id?: mixed, quantity?: mixed, size?: mixed}>  $items
     */
    public static function cartSubtotal(array $items): int
    {
        $tong = 0;
        foreach ($items as $item) {
            $product = Product::find($item['product_id'] ?? null);
            if (! $product) {
                continue;
            }
            try {
                $tong += ProductSizes::line($product, $item['size'] ?? null)['unit_price'] * max(0, (int) ($item['quantity'] ?? 0));
            } catch (Throwable) {
                continue;
            }
        }

        return $tong;
    }

    /** Phí cho quãng đường $km (km) theo loại xe. null = không đo được → phí dự phòng. */
    public static function feeForDistance(?float $km, string $vehicle = self::VEHICLE_MOTORCYCLE): int
    {
        $p = self::pricing();
        [$moCua, $kmMoCua, $moiKm, $congThem, $duPhong] = self::KEYS[$vehicle] ?? self::KEYS[self::VEHICLE_MOTORCYCLE];

        if ($km === null) {
            return $p[$duPhong];
        }

        $kmTinhTien = (int) ceil(max(0, $km));
        $goc = $p[$moCua] + max(0, $kmTinhTien - $p[$kmMoCua]) * $p[$moiKm];
        $sauCong = $goc * (100 + $p[$congThem]) / 100;

        return (int) (ceil($sauCong / self::ROUND_TO) * self::ROUND_TO);
    }

    /** Xoá bảng giá đã nhớ (test, hoặc sau khi sửa settings trong cùng tiến trình). */
    public static function flush(): void
    {
        self::$cache = null;
    }

    /** @return array<string, int> bảng giá đang áp dụng */
    public static function pricing(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $raw = Setting::query()
            ->whereIn('type', array_keys(self::DEFAULTS))
            ->pluck('value', 'type');

        $out = [];
        foreach (self::DEFAULTS as $type => $default) {
            $v = $raw[$type] ?? null;
            // Rỗng/chữ → mặc định, KHÔNG ép thành 0 (0₫/km là shop bù lỗ ship).
            $out[$type] = max(0, min(self::MAX[$type], is_numeric($v) ? (int) $v : $default));
        }

        return self::$cache = $out;
    }
}
