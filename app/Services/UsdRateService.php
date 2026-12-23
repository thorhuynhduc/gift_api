<?php

namespace App\Services;

use Core\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tỷ giá USD để website bản /en hiện giá quy đổi bên cạnh giá VNĐ.
 *
 * Chỉ để hiển thị cho khách nước ngoài dễ hình dung — PayOS vẫn thu VNĐ, không
 * chỗ nào tính tiền theo con số này.
 *
 * Lưu ở bảng `settings`:
 * - `usd_rate`        số VNĐ cho 1 USD. Type KHÔNG có tiền tố `flag_` vì website
 *                     đọc nó qua endpoint công khai GET /settings.
 * - `flag_usd_rate_auto` '1' = lệnh `rates:update-usd` chạy mỗi sáng tự ghi đè
 *                     `usd_rate`; '0' = admin nhập tay. Thiếu dòng = coi như bật.
 *
 * Nguồn: Vietcombank (giá BÁN — gần nhất với số tiền khách thật sự phải đổi),
 * lỗi thì lấy open.er-api.com (tỷ giá trung bình quốc tế, thấp hơn ~1%). Cả hai
 * cùng lỗi thì giữ nguyên số cũ — website vẫn hiện được, chỉ hơi cũ.
 */
class UsdRateService
{
    public const RATE_TYPE = 'usd_rate';

    public const AUTO_FLAG_TYPE = 'flag_usd_rate_auto';

    // Khớp useSiteSettings bên fe: ngoài khoảng này website bỏ qua số đã lưu.
    public const MIN = 10000;

    public const MAX = 100000;

    private const VCB_URL = 'https://portal.vietcombank.com.vn/Usercontrols/TVPortal.TyGia/pXML.aspx';

    private const ER_API_URL = 'https://open.er-api.com/v6/latest/USD';

    public static function autoEnabled(): bool
    {
        $value = Setting::query()->where('type', self::AUTO_FLAG_TYPE)->value('value');

        return $value === null || (string) $value === '1';
    }

    /**
     * Lấy tỷ giá mới rồi ghi vào `usd_rate`.
     *
     * @return array{rate: int, source: string}|null null = không nguồn nào trả được số hợp lệ
     */
    public function refresh(): ?array
    {
        $nguon = [
            'Vietcombank' => fn () => $this->fromVietcombank(),
            'open.er-api.com' => fn () => $this->fromErApi(),
        ];

        foreach ($nguon as $ten => $lay) {
            try {
                $rate = $lay();
            } catch (Throwable $e) {
                Log::warning("UsdRateService: {$ten} lỗi", ['error' => $e->getMessage()]);

                continue;
            }

            if ($rate !== null && $rate >= self::MIN && $rate <= self::MAX) {
                $this->save($rate, $ten);

                return ['rate' => $rate, 'source' => $ten];
            }

            Log::warning("UsdRateService: {$ten} trả số không hợp lệ", ['rate' => $rate]);
        }

        return null;
    }

    /** Giá bán USD trong file XML công khai của Vietcombank, dạng "26,040.00". */
    private function fromVietcombank(): ?int
    {
        $xml = Http::timeout(10)->get(self::VCB_URL)->throw()->body();

        if (! preg_match('/<Exrate\s+CurrencyCode="USD"[^>]*\bSell="([\d,.]+)"/i', $xml, $m)) {
            return null;
        }

        return (int) round((float) str_replace(',', '', $m[1]));
    }

    private function fromErApi(): ?int
    {
        $vnd = Http::timeout(10)->get(self::ER_API_URL)->throw()->json('rates.VND');

        return is_numeric($vnd) ? (int) round((float) $vnd) : null;
    }

    private function save(int $rate, string $source): void
    {
        Setting::query()->updateOrCreate(
            ['type' => self::RATE_TYPE],
            [
                // Ghi nguồn vào nhãn để admin biết số đang hiện lấy từ đâu.
                'label' => "Tỷ giá USD (tự động · {$source})",
                'value' => (string) $rate,
                'sort_order' => 92,
                'status' => 1,
            ]
        );
    }
}
