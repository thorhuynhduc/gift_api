<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Gợi ý địa chỉ + đo quãng đường (km) từ tiệm tới khách bằng Vietmap Maps API.
 *
 * Cấu hình ở config/services.php → `vietmap`:
 *   - VIETMAP_API_KEY        key Vietmap — CHỈ nằm ở server, website gọi gợi ý qua
 *                            GET /shipping/suggest chứ không gọi thẳng Vietmap
 *   - VIETMAP_ORIGIN         địa chỉ tiệm (mặc định K325/54/77 Hùng Vương), tra toạ độ một lần rồi nhớ
 *   - VIETMAP_ORIGIN_LATLNG  "lat,lng" của tiệm — điền thì khỏi tra (chính xác hơn)
 *   - VIETMAP_VEHICLE        motorcycle (mặc định, giao hoa bằng xe máy) | car
 *   - VIETMAP_DAILY_LIMIT    trần transaction/ngày, chặn bị spam đốt tiền (mặc định 2.000)
 *
 * Luồng (mỗi bước = 1 transaction ≈ 50₫, xem docs/VIETMAP.md):
 *   khách gõ  → Autocomplete v4 → danh sách gợi ý có `ref_id` (KHÔNG có toạ độ)
 *   khách chọn → Place v4 (ref_id → lat,lng) → Route v4 (tiệm → khách) → km
 *   khách gõ tay không chọn → Search v4 lấy ref_id đầu tiên rồi đi tiếp như trên
 *
 * Trả null / [] (KHÔNG ném lỗi) khi: chưa có key, Vietmap lỗi/timeout/hết quota,
 * không tìm thấy đường, vượt trần ngày, hoặc địa chỉ gõ tay ra chỗ quá xa.
 * ShippingService coi null là "thu phí dự phòng" — khách vẫn đặt được.
 *
 * Mọi kết quả đều cache (gợi ý 30 ngày, toạ độ + km 180 ngày, toạ độ tiệm vĩnh
 * viễn — đường sá ít đổi): khách F5, sửa giỏ, bấm thanh toán lại, khách sau gõ
 * cùng địa chỉ… không tốn thêm transaction nào. Website còn tự lọc lại gợi ý cũ
 * khi khách gõ tiếp (AddressAutocomplete.vue) — xem docs/VIETMAP.md mục 5.
 */
class VietmapService
{
    private const BASE = 'https://maps.vietmap.vn/api';

    private const CACHE_DAYS = 180;

    private const SUGGEST_CACHE_DAYS = 30;

    /** Gõ chưa đủ chừng này chữ cái (không tính số) thì chưa gợi ý — "23 V" hỏi cũng vô ích. */
    private const MIN_LETTERS = 3;

    /**
     * Địa chỉ GÕ TAY mà ra quá mức này (km) thì coi như tra nhầm — "23 Võ Sạ" không
     * kèm thành phố có thể khớp sang tỉnh khác, tính ra phí vài trăm nghìn.
     * Không áp cho ref_id: khách đã tự chọn đúng địa điểm trên gợi ý.
     */
    private const MAX_KM_GO_TAY = 60;

    public function enabled(): bool
    {
        return $this->key() !== '';
    }

    /**
     * Gợi ý địa chỉ cho ô nhập ở /thanh-toan.
     *
     * @return array<int, array{ref_id: string, name: string, address: string, display: string}>
     */
    public function suggest(string $text): array
    {
        // Chuẩn hoá để "23 Võ Sạ", "23  võ sạ," dùng chung một cache
        $text = trim(preg_replace('/\s+/u', ' ', $text), " \t,.;-");
        if (! $this->enabled() || preg_match_all('/\pL/u', $text) < self::MIN_LETTERS) {
            return [];
        }

        $cacheKey = 'vietmap:suggest:'.md5(mb_strtolower($text));
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $tam = $this->origin();
        $data = $this->get('/autocomplete/v4', array_filter([
            'text' => $text,
            // Ưu tiên kết quả gần tiệm; chưa có toạ độ tiệm thì xếp theo độ khớp chữ
            'focus' => $tam ? implode(',', $tam) : null,
            // 5 = địa chỉ mới (sau sáp nhập 2025) làm chính, bản cũ ở data_old
            'display_type' => 5,
        ]));
        if (! is_array($data)) {
            return [];
        }

        $out = [];
        foreach (array_slice($data, 0, 6) as $g) {
            if (empty($g['ref_id'])) {
                continue;
            }
            $out[] = [
                'ref_id' => (string) $g['ref_id'],
                'name' => (string) ($g['name'] ?? ''),
                'address' => (string) ($g['address'] ?? ''),
                'display' => (string) ($g['display'] ?? trim(($g['name'] ?? '').' '.($g['address'] ?? ''))),
            ];
        }
        Cache::put($cacheKey, $out, now()->addDays(self::SUGGEST_CACHE_DAYS));

        return $out;
    }

    /**
     * Quãng đường (km) từ tiệm tới địa chỉ khách. null = không đo được.
     * `$vehicle` = 'motorcycle' | 'car' (đơn lớn giao bằng ô tô); null = VIETMAP_VEHICLE.
     */
    public function distanceKm(?string $refId, ?string $address, ?string $vehicle = null): ?float
    {
        $refId = trim((string) $refId);
        $address = trim((string) $address);

        if (! $this->enabled() || ($refId === '' && $address === '')) {
            return null;
        }

        $tu = $this->origin();
        if (! $tu) {
            return null;
        }

        $goTay = $refId === '';
        if ($goTay) {
            // Khách hay chỉ gõ "23 Võ Sạ" — thêm thành phố để khỏi tra sang tỉnh khác
            // focus = toạ độ tiệm: từ 7/2025 Đà Nẵng gồm cả Quảng Nam cũ, "100 Nguyễn Văn
            // Linh, Đà Nẵng" không có focus khớp sang xã Trà My cách 80 km
            $refId = (string) $this->refForAddress(preg_match('/đà\s*nẵng|da\s*nang/iu', $address)
                ? $address
                : $address.', Đà Nẵng', $tu);
        }
        $den = $refId !== '' ? $this->coords($refId) : null;
        if (! $den) {
            return null;
        }

        $km = $this->routeKm($tu, $den, $vehicle);

        if ($km !== null && $goTay && $km > self::MAX_KM_GO_TAY) {
            Log::info('Vietmap: địa chỉ gõ tay ra quá xa, bỏ qua', ['address' => $address, 'km' => $km]);

            return null;
        }

        return $km;
    }

    /** Toạ độ tiệm: VIETMAP_ORIGIN_LATLNG, không có thì tra VIETMAP_ORIGIN một lần rồi nhớ. */
    private function origin(): ?array
    {
        $cfg = trim((string) config('services.vietmap.origin_latlng'));
        if (preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', $cfg, $m)) {
            return [(float) $m[1], (float) $m[2]];
        }

        // Tra một lần rồi nhớ vĩnh viễn (chỉ nhớ khi tra được). Đổi VIETMAP_ORIGIN
        // thì khoá cache đổi theo → tự tra lại.
        $diaChi = (string) config('services.vietmap.origin');
        $cacheKey = 'vietmap:origin:'.md5($diaChi);
        $toaDo = Cache::get($cacheKey);
        if (is_array($toaDo)) {
            return $toaDo;
        }
        $ref = $this->refForAddress($diaChi);
        $toaDo = $ref ? $this->coords($ref) : null;
        if ($toaDo) {
            Cache::forever($cacheKey, $toaDo);
        }

        return $toaDo;
    }

    /** Search v4: địa chỉ đầy đủ → ref_id của kết quả khớp nhất (gần $focus nhất nếu có). */
    private function refForAddress(string $address, ?array $focus = null): ?string
    {
        $cacheKey = 'vietmap:ref:'.md5(mb_strtolower(trim($address)).'|'.($focus ? implode(',', $focus) : ''));
        $ref = Cache::get($cacheKey);
        if (is_string($ref)) {
            return $ref;
        }

        $data = $this->get('/search/v4', array_filter([
            'text' => $address,
            'display_type' => 5,
            'focus' => $focus ? implode(',', $focus) : null,
        ]));
        $ref = is_array($data) ? ($data[0]['ref_id'] ?? null) : null;
        if (! is_string($ref) || $ref === '') {
            return null;
        }
        Cache::put($cacheKey, $ref, now()->addDays(self::CACHE_DAYS));

        return $ref;
    }

    /** Place v4: ref_id → [lat, lng]. */
    private function coords(string $refId): ?array
    {
        $cacheKey = 'vietmap:place:'.md5($refId);
        $toaDo = Cache::get($cacheKey);
        if (is_array($toaDo)) {
            return $toaDo;
        }

        $data = $this->get('/place/v4', ['refid' => $refId]);
        if (! is_array($data) || ! is_numeric($data['lat'] ?? null) || ! is_numeric($data['lng'] ?? null)) {
            return null;
        }
        $toaDo = [(float) $data['lat'], (float) $data['lng']];
        Cache::put($cacheKey, $toaDo, now()->addDays(self::CACHE_DAYS));

        return $toaDo;
    }

    /** Route v4: km đường đi giữa hai toạ độ. Xe máy không ra đường thì thử ô tô. */
    private function routeKm(array $tu, array $den, ?string $vehicle = null): ?float
    {
        // Loại xe nằm trong khoá cache → km xe máy và ô tô không lẫn nhau
        $xe = $vehicle ?: (string) config('services.vietmap.vehicle', 'motorcycle');
        $cacheKey = 'vietmap:km:'.md5($xe.'|'.implode(',', $tu).'|'.implode(',', $den));
        $km = Cache::get($cacheKey);
        if (is_numeric($km)) {
            return (float) $km;
        }

        $km = $this->duong($tu, $den, $xe);
        if ($km === null && $xe !== 'car') {
            $km = $this->duong($tu, $den, 'car');
        }
        // Chỉ cache kết quả đo được. Lỗi tạm thời (timeout) thì lần sau thử lại.
        if ($km !== null) {
            Cache::put($cacheKey, $km, now()->addDays(self::CACHE_DAYS));
        }

        return $km;
    }

    private function duong(array $tu, array $den, string $xe): ?float
    {
        // `point` lặp lại hai lần → tự dựng query, http_build_query sẽ gộp mất
        $data = $this->get('/route/v4', ['vehicle' => $xe], [implode(',', $tu), implode(',', $den)]);
        if (! is_array($data) || ($data['code'] ?? null) !== 'OK') {
            return null;
        }
        $met = $data['paths'][0]['distance'] ?? null;

        return is_numeric($met) ? round($met / 1000, 2) : null;
    }

    /**
     * Gọi một API Vietmap (GET). Đếm transaction trong ngày, vượt trần thì thôi
     * không gọi nữa — thà thu phí dự phòng còn hơn bị spam đốt tiền.
     */
    private function get(string $path, array $params, array $points = []): mixed
    {
        $ngay = 'vietmap:tx:'.now('Asia/Ho_Chi_Minh')->format('Ymd');
        $tran = (int) config('services.vietmap.daily_limit', 2000);
        if ($tran > 0 && (int) Cache::get($ngay, 0) >= $tran) {
            Log::warning('Vietmap: đã chạm trần transaction trong ngày, tạm ngừng gọi', ['limit' => $tran]);

            return null;
        }
        Cache::add($ngay, 0, now()->addDays(2));
        Cache::increment($ngay);

        $qs = http_build_query(['apikey' => $this->key()] + $params);
        foreach ($points as $p) {
            $qs .= '&point='.rawurlencode($p);
        }

        try {
            $res = Http::timeout(6)->acceptJson()->get(self::BASE.$path.'?'.$qs);
            if (! $res->ok()) {
                // Không log query: trong đó có apikey
                Log::warning('Vietmap: API lỗi', ['path' => $path, 'status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);

                return null;
            }

            return $res->json();
        } catch (Throwable $e) {
            Log::warning('Vietmap: không gọi được API', ['path' => $path, 'error' => str_replace($this->key(), '***', $e->getMessage())]);

            return null;
        }
    }

    private function key(): string
    {
        return trim((string) config('services.vietmap.api_key'));
    }
}
