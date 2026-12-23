<?php

namespace App\Services;

use App\Enums\ExceptionCode;
use App\Exceptions\BusinessException;
use Core\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PayPal Checkout (Orders API v2) cho khách nước ngoài / Việt kiều.
 *
 * Luồng (tiền chỉ di chuyển khi SERVER gọi capture):
 *   1. Checkout/Store (payment_method=paypal) tạo đơn `pending_payment` + dòng
 *      `payments` method=paypal, CHỐT số USD (charged_amount) theo tỷ giá
 *      `usd_rate` + phí PayPal (quote(): hoà vốn sau phí giao dịch + phí đổi tiền).
 *   2. Trang đơn hàng hiện nút PayPal → POST /orders/track/{uuid}/paypal/order
 *      → createOrder() với đúng số USD đã chốt (không nhận số từ trình duyệt).
 *   3. Khách duyệt trên PayPal → POST /orders/track/{uuid}/paypal/capture
 *      → capture() + kiểm tra custom_id, tiền tệ, số tiền khớp → PaymentReconciler::markPaid.
 *
 * PayPal không nhận VND với tài khoản Việt Nam nhận tiền quốc tế nên thu USD.
 */
class PayPalService
{
    public const METHOD = 'paypal';

    public const CURRENCY = 'USD';

    /** Khớp DEFAULT_USD_RATE ở fe/composables/useSiteSettings.js */
    private const DEFAULT_USD_RATE = 26000;

    public static function configured(): bool
    {
        return (string) config('paypal.client_id') !== '' && (string) config('paypal.secret') !== '';
    }

    /**
     * Phí PayPal thu của shop (xem config/paypal.php), chặn trong khoảng hợp lý
     * để lỡ gõ sai .env (vd 4.4 thay vì 0.044) không ra số tiền vô lý.
     *
     * @return array{percent: float, fixed: float, fx: float}
     */
    public static function fees(): array
    {
        return [
            'percent' => max(0.0, min(0.15, (float) config('paypal.fee_percent', 0.044))),
            'fixed' => max(0.0, min(2.0, (float) config('paypal.fee_fixed', 0.30))),
            'fx' => max(0.0, min(0.10, (float) config('paypal.fx_fee', 0.045))),
        ];
    }

    /**
     * Báo giá PayPal cho số VNĐ phải thu — tính sao cho sau khi PayPal trừ phí
     * giao dịch và phí đổi ngoại tệ, shop nhận về ĐỦ số VNĐ (hoà vốn).
     *
     * base = giá đơn quy USD, fee = phí PayPal khách trả thêm, total = base + fee
     *
     * @return array{base: float, fee: float, total: float}
     */
    public static function quote(int $vnd): array
    {
        $f = self::fees();
        $base = $vnd / self::usdRate();
        $total = ($base / (1 - $f['fx']) + $f['fixed']) / (1 - $f['percent']);
        // Làm tròn LÊN tới cent (round trước để 16.8000000001 không thành 16.81)
        $total = max(1.0, ceil(round($total * 100, 4)) / 100);
        $base = min(round($base, 2), $total);

        return ['base' => $base, 'fee' => round($total - $base, 2), 'total' => $total];
    }

    /** Số VNĐ cho 1 USD — cùng nguồn website dùng để hiện giá USD. */
    public static function usdRate(): int
    {
        $n = (int) preg_replace('/[^\d]/', '', (string) Setting::query()->where('type', UsdRateService::RATE_TYPE)->value('value'));

        return $n >= UsdRateService::MIN && $n <= UsdRateService::MAX ? $n : self::DEFAULT_USD_RATE;
    }

    /** Tổng USD khách trả qua PayPal cho số VNĐ phải thu (đã gồm phí PayPal). */
    public static function usdFor(int $vnd): float
    {
        return self::quote($vnd)['total'];
    }

    private function baseUrl(): string
    {
        return config('paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function token(): string
    {
        $key = 'paypal_token_'.config('paypal.mode').'_'.md5((string) config('paypal.client_id'));

        $cached = Cache::get($key);
        if ($cached) {
            return $cached;
        }

        $res = Http::asForm()
            ->withBasicAuth((string) config('paypal.client_id'), (string) config('paypal.secret'))
            ->timeout(20)
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $res->successful() || ! $res->json('access_token')) {
            Log::error('PayPal: khong lay duoc token', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);
            $this->fail();
        }

        // Token sống ~9 giờ; giữ ít hơn để không dùng token sắp hết hạn
        Cache::put($key, $res->json('access_token'), max(60, (int) $res->json('expires_in', 3600) - 300));

        return $res->json('access_token');
    }

    private function api(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withToken($this->token())->acceptJson()->asJson()->timeout(30)->baseUrl($this->baseUrl());
    }

    /**
     * Tạo đơn PayPal cho một dòng `payments` (method=paypal) với số USD đã chốt.
     *
     * @return string id đơn PayPal
     */
    public function createOrder(object $payment, object $order): string
    {
        $soTien = number_format((float) $payment->charged_amount, 2, '.', '');

        $res = $this->api()
            ->withHeaders(['PayPal-Request-Id' => 'hdn-create-'.$payment->order_code.'-'.Str::random(8)])
            ->post('/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $payment->order_code,
                    'custom_id' => (string) $payment->order_code,
                    'invoice_id' => 'HDN-'.$payment->order_code,
                    'description' => mb_substr('Gift Da Nang - gift order #'.$order->id, 0, 127),
                    'amount' => ['currency_code' => self::CURRENCY, 'value' => $soTien],
                ]],
                'payment_source' => [
                    'paypal' => [
                        'experience_context' => [
                            'brand_name' => 'Gift Da Nang',
                            'shipping_preference' => 'NO_SHIPPING',
                            'user_action' => 'PAY_NOW',
                        ],
                    ],
                ],
            ]);

        $id = $res->json('id');
        if (! $res->successful() || ! $id) {
            Log::error('PayPal: tao don loi', ['order_code' => $payment->order_code, 'status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
            $this->fail();
        }

        return (string) $id;
    }

    /**
     * Capture đơn PayPal đã được khách duyệt. Gọi lại (bấm 2 lần, mạng chập)
     * thì PayPal báo ORDER_ALREADY_CAPTURED → đọc lại đơn thay vì báo lỗi.
     *
     * @return array dữ liệu đơn PayPal sau capture
     */
    public function capture(string $paypalOrderId): array
    {
        try {
            $res = $this->api()
                ->withHeaders(['PayPal-Request-Id' => 'hdn-capture-'.$paypalOrderId])
                ->withBody('{}', 'application/json')
                ->post('/v2/checkout/orders/'.rawurlencode($paypalOrderId).'/capture');
        } catch (ConnectionException $e) {
            // Mạng chập / quá 30 giây: PayPal CÓ THỂ đã trừ tiền rồi. Hỏi lại đơn,
            // đừng báo lỗi suông — báo lỗi là khách bấm lại và bị trừ lần hai.
            Log::warning('PayPal: capture khong co phan hoi, hoi lai don', ['id' => $paypalOrderId, 'error' => $e->getMessage()]);
            $don = $this->getOrder($paypalOrderId);

            return ($don['status'] ?? '') === 'COMPLETED' ? $don : ['status' => 'UNKNOWN', 'issue' => 'NETWORK'];
        }

        if ($res->successful()) {
            return $res->json();
        }

        if ($this->issue($res) === 'ORDER_ALREADY_CAPTURED') {
            return $this->getOrder($paypalOrderId);
        }

        Log::warning('PayPal: capture loi', ['id' => $paypalOrderId, 'status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);

        return ['status' => 'FAILED', 'issue' => $this->issue($res)];
    }

    /**
     * Đọc đơn PayPal. Không bao giờ ném lỗi mạng: trả status `UNKNOWN` (không
     * hỏi được — người gọi phải coi như CHƯA BIẾT, không được coi là chưa trả)
     * hoặc `NOT_FOUND` (PayPal không có/đã xoá đơn chưa duyệt → chắc chắn chưa trả).
     */
    public function getOrder(string $paypalOrderId): array
    {
        try {
            $res = $this->api()->get('/v2/checkout/orders/'.rawurlencode($paypalOrderId));
        } catch (ConnectionException $e) {
            Log::warning('PayPal: doc don loi mang', ['id' => $paypalOrderId, 'error' => $e->getMessage()]);

            return ['status' => 'UNKNOWN'];
        }

        if ($res->status() === 404) {
            return ['status' => 'NOT_FOUND'];
        }

        return $res->successful() ? $res->json() : ['status' => 'UNKNOWN'];
    }

    /**
     * Đơn PayPal đã thu ĐỦ đúng số tiền của dòng payments này chưa.
     * Kiểm cả custom_id: không cho lấy một đơn PayPal của đơn khác (rẻ hơn) để
     * "trả" cho đơn này.
     *
     * @return string|null id giao dịch capture nếu hợp lệ
     */
    public function verifiedCaptureId(array $ppOrder, object $payment): ?string
    {
        $unit = $ppOrder['purchase_units'][0] ?? [];
        $cap = $unit['payments']['captures'][0] ?? null;

        // Phản hồi capture để custom_id ở cấp capture; GET đơn thì ở purchase_unit
        $ma = (string) ($cap['custom_id'] ?? $unit['custom_id'] ?? $unit['reference_id'] ?? '');

        $ok = ($ppOrder['status'] ?? '') === 'COMPLETED'
            && $ma === (string) $payment->order_code
            && $cap
            && ($cap['status'] ?? '') === 'COMPLETED'
            && ($cap['amount']['currency_code'] ?? '') === self::CURRENCY
            && abs((float) ($cap['amount']['value'] ?? 0) - (float) $payment->charged_amount) < 0.005;

        if (! $ok) {
            Log::warning('PayPal: don khong khop', ['order_code' => $payment->order_code, 'pp' => $ppOrder['id'] ?? null, 'status' => $ppOrder['status'] ?? null]);
        }

        return $ok ? (string) $cap['id'] : null;
    }

    private function issue(Response $res): ?string
    {
        return $res->json('details.0.issue') ?? $res->json('name');
    }

    private function fail(): never
    {
        throw new BusinessException(__('Không kết nối được PayPal, vui lòng thử lại hoặc chọn cách thanh toán khác.'), ExceptionCode::BAD_REQUEST);
    }
}
