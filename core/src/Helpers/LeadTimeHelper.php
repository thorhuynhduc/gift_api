<?php

namespace Core\Helpers;

use Core\Models\Product;
use Core\Models\Setting;

/**
 * Khoảng chờ tối thiểu giữa lúc khách đặt và lúc giao, admin sửa được ở
 * /settings mà không cần deploy.
 *
 * Lưu ở bảng `settings` thành hai dòng riêng (`order_lead_days`,
 * `order_lead_hours`) thay vì hằng số trong code, vì tiệm cần siết/nới theo mùa:
 * ngày lễ thì đặt trước 2-3 ngày, ngày thường có thể cho giao trong ngày.
 *
 * Type KHÔNG mang tiền tố `flag_` là cố ý: endpoint công khai GET /settings loại
 * mọi dòng `flag_*`, mà website cần đọc đúng hai con số này để khoá lịch chọn
 * giờ giao cho khớp với validate ở server.
 */
class LeadTimeHelper
{
    public const TYPE_DAYS = 'order_lead_days';

    public const TYPE_HOURS = 'order_lead_hours';

    /** 1 = đặt hôm nay thì sớm nhất giao ngày mai. 0 = cho phép giao trong ngày. */
    public const DEFAULT_DAYS = 1;

    public const DEFAULT_HOURS = 2;

    public const MAX_DAYS = 30;

    public const MAX_HOURS = 72;

    /** Nhớ trong một request: mỗi lần validate đơn là đọc tới hai lần. */
    private static array $cache = [];

    public static function days(): int
    {
        return self::read(self::TYPE_DAYS, self::DEFAULT_DAYS, self::MAX_DAYS);
    }

    public static function hours(): int
    {
        return self::read(self::TYPE_HOURS, self::DEFAULT_HOURS, self::MAX_HOURS);
    }

    /**
     * Chuẩn hoá ô "số ngày đặt trước" của MỘT sản phẩm trước khi lưu.
     *
     * Trả null khi để trống — nghĩa là mẫu bình thường, theo mức chung. Phân biệt
     * rõ với 0 (mẫu này giao được trong ngày kể cả khi mức chung bắt đặt trước).
     */
    public static function productDays(mixed $raw): ?int
    {
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return null;
        }

        return max(0, min(self::MAX_DAYS, (int) $raw));
    }

    /**
     * Số ngày đặt trước thực sự áp cho một đơn: mẫu nào chờ lâu nhất thì cả đơn
     * phải chờ theo mẫu đó, và không bao giờ thấp hơn mức chung của tiệm.
     *
     * `$productIds` là id các sản phẩm trong giỏ.
     */
    public static function daysForProducts(array $productIds): int
    {
        $chung = self::days();

        if (! $productIds) {
            return $chung;
        }

        $rieng = Product::query()
            ->whereIn('id', array_unique($productIds))
            ->whereNotNull('lead_days')
            ->max('lead_days');

        return max($chung, (int) $rieng);
    }

    /**
     * Mẫu nào trong giỏ đang kéo dài thời gian chờ, để báo cho khách biết vì sao
     * không chọn được ngày gần. Trả [] khi không mẫu nào vượt mức chung.
     *
     * @return array<int, array{name: string, lead_days: int}>
     */
    public static function slowProducts(array $productIds): array
    {
        if (! $productIds) {
            return [];
        }

        return Product::query()
            ->whereIn('id', array_unique($productIds))
            ->whereNotNull('lead_days')
            ->where('lead_days', '>', self::days())
            ->orderByDesc('lead_days')
            ->get(['name', 'lead_days'])
            ->map(fn ($p) => ['name' => (string) $p->name, 'lead_days' => (int) $p->lead_days])
            ->all();
    }

    private static function read(string $type, int $default, int $max): int
    {
        if (array_key_exists($type, self::$cache)) {
            return self::$cache[$type];
        }

        $raw = Setting::query()->where('type', $type)->value('value');

        // Chuỗi rỗng hoặc chữ thì về mặc định, KHÔNG ép thành 0: 0 nghĩa là
        // "nhận đơn giao ngay trong ngày", quá xa ý định của người gõ nhầm.
        $value = is_numeric($raw) ? (int) $raw : $default;

        return self::$cache[$type] = max(0, min($max, $value));
    }
}
