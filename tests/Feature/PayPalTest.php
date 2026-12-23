<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Services\PayOSService;
use App\Services\PayPalService;
use Core\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Luồng PayPal: chốt số USD lúc đặt → tạo đơn PayPal → capture ở server.
 * PayPal được giả lập bằng Http::fake — không gọi mạng thật.
 */
class PayPalTest extends TestCase
{
    use DatabaseTransactions;

    private const SB = 'https://api-m.sandbox.paypal.com';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'paypal.client_id' => 'test-client',
            'paypal.secret' => 'test-secret',
            'paypal.mode' => 'sandbox',
            'paypal.fee_percent' => 0.044,
            'paypal.fee_fixed' => 0.30,
            'paypal.fx_fee' => 0.045,
        ]);
        Setting::query()->updateOrCreate(['type' => 'usd_rate'], ['label' => 'USD', 'value' => '25000', 'status' => 1]);
        // Checkout tạo mã thanh toán bằng PayOSService::newOrderCode() — không gọi mạng
        $this->mock(PayOSService::class, fn ($m) => $m->shouldReceive('newOrderCode')->andReturn((int) (now()->getTimestampMs() . random_int(10, 99))));
    }

    private function datPayPal(int $gia = 400000): array
    {
        $product = $this->makeProduct(['price' => $gia]);

        $res = $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Khách PayPal',
            'customer_phone' => '0905234678',
            'delivery_address' => '1 Hùng Vương, Đà Nẵng',
            // Ngày giao theo giờ VN, cách 2 ngày (tránh lệch UTC — CLAUDE.md gotcha 3)
            'delivery_time' => now('Asia/Ho_Chi_Minh')->addDays(2)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'payment_method' => 'paypal',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertOk();

        $d = $res->json('data');
        $p = DB::table('payments')->where('order_id', $d['order_id'])->first();

        return [$d, $p];
    }

    private function fakePayPal(array $routes): void
    {
        Http::fake(array_merge([
            self::SB.'/v1/oauth2/token' => Http::response(['access_token' => 'TOKEN', 'expires_in' => 32400]),
        ], $routes));
    }

    private function captured(object $p, ?string $value = null, string $currency = 'USD'): array
    {
        return [
            'id' => 'PP-ORDER-1',
            'status' => 'COMPLETED',
            'purchase_units' => [[
                'reference_id' => (string) $p->order_code,
                'payments' => ['captures' => [[
                    'id' => 'CAP-123',
                    'status' => 'COMPLETED',
                    'custom_id' => (string) $p->order_code,
                    'amount' => ['currency_code' => $currency, 'value' => $value ?? number_format((float) $p->charged_amount, 2, '.', '')],
                ]]],
            ]],
        ];
    }

    public function test_methods_bao_paypal_theo_cau_hinh(): void
    {
        $this->getJson('/api/v1/payments/methods')->assertJsonPath('data.paypal', true)->assertJsonPath('data.paypal_fee.percent', 0.044)->assertJsonPath('data.paypal_fee.fixed', 0.3);

        config(['paypal.secret' => '']);
        $this->getJson('/api/v1/payments/methods')->assertJsonPath('data.paypal', false);
    }

    public function test_checkout_paypal_chot_so_usd_va_giu_don_cho_thanh_toan(): void
    {
        [$d, $p] = $this->datPayPal();

        $this->assertSame('paypal', $d['payment_method']);
        $this->assertSame('paypal', $p->method);
        $this->assertSame('PENDING', $p->status);
        $this->assertSame('USD', $p->charged_currency);
        // (VNĐ ÷ 25000 ÷ (1 − 4,5%) + 0,30) ÷ (1 − 4,4%), làm tròn lên tới cent
        $mongDoi = ceil(round(($p->amount / 25000 / 0.955 + 0.30) / 0.956 * 100, 4)) / 100;
        $this->assertEqualsWithDelta($mongDoi, (float) $p->charged_amount, 0.001);
        $this->assertSame(number_format($mongDoi, 2, '.', ''), $d['amount_usd']);
        // Tách rõ cho khách: giá đơn + phí PayPal = tổng
        $goc = round($p->amount / 25000, 2);
        $this->assertSame(number_format($goc, 2, '.', ''), $d['base_usd']);
        $this->assertEqualsWithDelta($mongDoi - $goc, (float) $d['fee_usd'], 0.001);
        $this->assertEqualsWithDelta($mongDoi - $goc, (float) $p->charged_fee, 0.001);
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::PENDING_PAYMENT]);
        $this->assertGreaterThan(now()->getTimestamp(), (int) $p->expired_at);
    }

    public function test_checkout_paypal_bi_chan_khi_chua_cau_hinh(): void
    {
        config(['paypal.client_id' => '']);
        $product = $this->makeProduct(['price' => 300000]);

        $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Khách Không PayPal',
            'customer_phone' => '0905234678',
            'delivery_address' => '1 Hùng Vương, Đà Nẵng',
            'delivery_time' => now('Asia/Ho_Chi_Minh')->addDays(2)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'payment_method' => 'paypal',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertStatus(400);

        $this->assertDatabaseMissing('orders', ['customer_name' => 'Khách Không PayPal']);
    }

    public function test_track_tra_thong_tin_paypal_khi_con_cho(): void
    {
        [$d, $p] = $this->datPayPal();

        $this->getJson('/api/v1/orders/track/'.$d['order_uuid'])
            ->assertOk()
            ->assertJsonPath('data.payment.method', 'paypal')
            ->assertJsonPath('data.payment.paypal.client_id', 'test-client')
            ->assertJsonPath('data.payment.paypal.currency', 'USD')
            ->assertJsonPath('data.payment.paypal.amount', number_format((float) $p->charged_amount, 2, '.', ''))
            ->assertJsonPath('data.payment.paypal.fee', number_format((float) $p->charged_fee, 2, '.', ''))
            ->assertJsonPath('data.payment.paypal.base', number_format((float) $p->charged_amount - (float) $p->charged_fee, 2, '.', ''));
    }

    public function test_tao_don_paypal_dung_so_tien_server_da_chot(): void
    {
        [$d, $p] = $this->datPayPal();
        $this->fakePayPal([self::SB.'/v2/checkout/orders' => Http::response(['id' => 'PP-ORDER-1', 'status' => 'CREATED'], 201)]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/order', ['amount' => '0.01'])
            ->assertOk()->assertJsonPath('data.id', 'PP-ORDER-1');

        Http::assertSent(function (Request $r) use ($p) {
            if (! str_ends_with($r->url(), '/v2/checkout/orders')) {
                return false;
            }
            $u = $r['purchase_units'][0];

            // Bỏ qua số tiền trình duyệt gửi lên (0.01), dùng số đã chốt
            return $u['amount']['currency_code'] === 'USD'
                && $u['amount']['value'] === number_format((float) $p->charged_amount, 2, '.', '')
                && $u['custom_id'] === (string) $p->order_code
                && $r['intent'] === 'CAPTURE';
        });
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'provider_order_id' => 'PP-ORDER-1']);
    }

    public function test_capture_thanh_cong_dua_don_len_new_va_goi_lai_khong_capture_lan_hai(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => Http::response($this->captured($p), 201)]);

        $url = '/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture';
        $this->postJson($url, ['paypal_order_id' => 'PP-ORDER-1'])->assertOk()->assertJsonPath('data.status', 'PAID');

        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PAID', 'provider_capture_id' => 'CAP-123']);
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::NEW, 'payment_status' => 'paid']);

        // Bấm lần 2 / tải lại: trả PAID, không gọi capture nữa
        $soLanTruoc = count(Http::recorded());
        $this->postJson($url, ['paypal_order_id' => 'PP-ORDER-1'])->assertOk()->assertJsonPath('data.status', 'PAID');
        $this->assertCount($soLanTruoc, Http::recorded());

        // Trang kết quả hỏi trạng thái: đọc DB, không hỏi PayOS
        $this->getJson('/api/v1/payments/'.$p->order_code.'/status')->assertJsonPath('status', 'PAID');
    }

    public function test_capture_tu_choi_ma_paypal_khong_phai_cua_don(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-KHAC'])->assertStatus(400);

        Http::assertNothingSent();
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::PENDING_PAYMENT]);
    }

    public function test_capture_sai_so_tien_hoac_tien_te_khong_ghi_nhan(): void
    {
        foreach ([['0.50', 'USD'], [null, 'EUR']] as [$value, $cur]) {
            [$d, $p] = $this->datPayPal();
            DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
            Http::swap(new \Illuminate\Http\Client\Factory);
            $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => Http::response($this->captured($p, $value, $cur), 201)]);

            $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])
                ->assertOk()->assertJsonPath('data.status', 'FAILED');

            $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PENDING']);
            $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::PENDING_PAYMENT]);
        }
    }

    public function test_capture_don_cua_ma_khac_custom_id_khong_ghi_nhan(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $gia = $this->captured($p);
        $gia['purchase_units'][0]['payments']['captures'][0]['custom_id'] = '999';
        $gia['purchase_units'][0]['reference_id'] = '999';
        $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => Http::response($gia, 201)]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])
            ->assertJsonPath('data.status', 'FAILED');
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::PENDING_PAYMENT]);
    }

    public function test_the_bi_tu_choi_tra_issue_de_sdk_cho_chon_lai(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => Http::response(
            ['name' => 'UNPROCESSABLE_ENTITY', 'details' => [['issue' => 'INSTRUMENT_DECLINED']]], 422
        )]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])
            ->assertJsonPath('data.status', 'FAILED')->assertJsonPath('data.issue', 'INSTRUMENT_DECLINED');
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PENDING']);
    }

    public function test_da_capture_truoc_do_thi_doc_lai_don_va_ghi_nhan(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $don = $this->captured($p);
        $don['purchase_units'][0]['custom_id'] = (string) $p->order_code;
        unset($don['purchase_units'][0]['payments']['captures'][0]['custom_id']);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => Http::response(['name' => 'UNPROCESSABLE_ENTITY', 'details' => [['issue' => 'ORDER_ALREADY_CAPTURED']]], 422),
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response($don, 200),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])
            ->assertJsonPath('data.status', 'PAID');
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::NEW]);
    }

    public function test_don_het_han_khong_cho_tao_hay_capture_paypal(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1', 'expired_at' => now()->subMinute()->getTimestamp()]);
        // Lệnh dọn hỏi PayPal trước: đơn PayPal không còn (khách chưa duyệt) → cho hết hạn
        $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response(['name' => 'RESOURCE_NOT_FOUND'], 404)]);
        $this->artisan('orders:expire-pending')->assertSuccessful();
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'EXPIRED']);

        Http::swap(new \Illuminate\Http\Client\Factory);
        $this->fakePayPal([]);
        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/order')->assertStatus(400);
        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])->assertStatus(400);
        Http::assertNothingSent();
    }

    public function test_bao_gia_hoa_von_sau_phi_paypal(): void
    {
        // 400000₫ = $16 → (16 ÷ 0,955 + 0,30) ÷ 0,956 = 17,8388 → $17,84
        $this->assertSame(['base' => 16.0, 'fee' => 1.84, 'total' => 17.84], PayPalService::quote(400000));
        $this->assertSame(17.84, PayPalService::usdFor(400000));
        $this->assertSame(1.0, PayPalService::usdFor(1000));

        // Shop nhận về đủ: trừ 4,4% + $0,30, đổi tiền mất 4,5% vẫn ≥ số VNĐ của đơn
        foreach ([150000, 400000, 1250000, 5000000] as $vnd) {
            $nhan = (PayPalService::usdFor($vnd) * (1 - 0.044) - 0.30) * (1 - 0.045) * 25000;
            $this->assertGreaterThanOrEqual($vnd, round($nhan), "don {$vnd}");
        }
    }

    public function test_capture_mat_ket_noi_nhung_paypal_da_thu_thi_van_ghi_nhan(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $don = $this->captured($p);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => fn () => throw new ConnectionException('timeout'),
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response($don, 200),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])
            ->assertOk()->assertJsonPath('data.status', 'PAID');
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::NEW]);
    }

    public function test_capture_mat_ket_noi_chua_thu_thi_bao_loi_mang_khong_ghi_nhan(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => fn () => throw new ConnectionException('timeout'),
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => fn () => throw new ConnectionException('timeout'),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/capture', ['paypal_order_id' => 'PP-ORDER-1'])
            ->assertOk()->assertJsonPath('data.status', 'FAILED')->assertJsonPath('data.issue', 'NETWORK');
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PENDING']);
    }

    public function test_bam_tra_lai_khi_don_paypal_cu_da_thu_tien_thi_khong_tao_don_moi(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response($this->captured($p), 200),
            self::SB.'/v2/checkout/orders' => Http::response(['id' => 'PP-ORDER-2'], 201),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/order')
            ->assertOk()->assertJsonPath('data.status', 'PAID')->assertJsonMissingPath('data.id');

        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/v2/checkout/orders'));
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PAID', 'provider_order_id' => 'PP-ORDER-1']);
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::NEW]);
    }

    public function test_bam_tra_lai_khi_don_paypal_cu_da_duyet_thi_thu_don_cu(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1/capture' => Http::response($this->captured($p), 201),
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response(['id' => 'PP-ORDER-1', 'status' => 'APPROVED'], 200),
            self::SB.'/v2/checkout/orders' => Http::response(['id' => 'PP-ORDER-2'], 201),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/order')->assertJsonPath('data.status', 'PAID');

        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/v2/checkout/orders'));
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::NEW]);
    }

    public function test_bam_tra_lai_khi_khong_hoi_duoc_paypal_thi_khong_tao_don_moi(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response(['name' => 'INTERNAL_SERVER_ERROR'], 500),
            self::SB.'/v2/checkout/orders' => Http::response(['id' => 'PP-ORDER-2'], 201),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/order')->assertStatus(400);

        Http::assertNotSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/v2/checkout/orders'));
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'provider_order_id' => 'PP-ORDER-1', 'status' => 'PENDING']);
    }

    public function test_bam_tra_lai_khi_don_cu_chua_duyet_thi_tao_don_moi(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1']);
        $this->fakePayPal([
            self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response(['id' => 'PP-ORDER-1', 'status' => 'CREATED'], 200),
            self::SB.'/v2/checkout/orders' => Http::response(['id' => 'PP-ORDER-2'], 201),
        ]);

        $this->postJson('/api/v1/orders/track/'.$d['order_uuid'].'/paypal/order')->assertJsonPath('data.id', 'PP-ORDER-2');
        $this->assertDatabaseHas('payments', ['id' => $p->id, 'provider_order_id' => 'PP-ORDER-2']);
    }

    public function test_don_het_han_nhung_paypal_da_thu_thi_ghi_nhan_khong_huy(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1', 'expired_at' => now()->subMinute()->getTimestamp()]);
        $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1' => Http::response($this->captured($p), 200)]);

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PAID']);
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::NEW]);
    }

    public function test_don_het_han_ma_khong_hoi_duoc_paypal_thi_de_lan_sau(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['provider_order_id' => 'PP-ORDER-1', 'expired_at' => now()->subMinute()->getTimestamp()]);
        $this->fakePayPal([self::SB.'/v2/checkout/orders/PP-ORDER-1' => fn () => throw new ConnectionException('timeout')]);

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'PENDING']);
        $this->assertDatabaseHas('orders', ['id' => $d['order_id'], 'order_status' => OrderStatus::PENDING_PAYMENT]);
    }

    public function test_don_het_han_chua_tao_don_paypal_thi_huy_khong_hoi_paypal(): void
    {
        [$d, $p] = $this->datPayPal();
        DB::table('payments')->where('id', $p->id)->update(['expired_at' => now()->subMinute()->getTimestamp()]);
        $this->fakePayPal([]);

        $this->artisan('orders:expire-pending')->assertSuccessful();

        $this->assertDatabaseHas('payments', ['id' => $p->id, 'status' => 'EXPIRED']);
        // Chưa có đơn PayPal thì không có gì để hỏi/thu. Chỉ kiểm tra không có
        // lệnh capture nào: DB dev có thể còn đơn PayPal thật khác đang hết hạn.
        Http::assertNotSent(fn (Request $r) => str_ends_with($r->url(), '/capture'));
    }
}
