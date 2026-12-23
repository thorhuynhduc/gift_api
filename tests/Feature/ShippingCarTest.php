<?php

namespace Tests\Feature;

use App\Services\ShippingService;
use App\Services\VietmapService;
use Core\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Đơn lớn (tạm tính ≥ mức admin đặt) tính phí ship theo bảng giá ô tô. */
class ShippingCarTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        // Bỏ mọi dòng bảng giá của DB dev → test chạy trên mặc định trong code
        Setting::where('type', 'like', 'shipping\_%')->delete();
        ShippingService::flush();
    }

    protected function tearDown(): void
    {
        ShippingService::flush();
        parent::tearDown();
    }

    private function datMuc(int $muc): void
    {
        Setting::create(['type' => ShippingService::TYPE_CAR_THRESHOLD, 'label' => 'Mức ô tô', 'value' => (string) $muc, 'status' => 1]);
        ShippingService::flush();
    }

    public function test_mac_dinh_tat_o_to(): void
    {
        $this->assertSame('motorcycle', ShippingService::vehicleFor(10_000_000));
    }

    public function test_bang_muc_la_o_to(): void
    {
        $this->datMuc(1_500_000);

        $this->assertSame('car', ShippingService::vehicleFor(1_500_000));
        $this->assertSame('motorcycle', ShippingService::vehicleFor(1_499_999));
    }

    public function test_phi_o_to(): void
    {
        // (25.000 + 3 × 8.000) × 1,2 = 58.800 → 59.000
        $this->assertSame(59_000, ShippingService::feeForDistance(5, 'car'));
        $this->assertSame(30_000, ShippingService::feeForDistance(2.0, 'car'));
        $this->assertSame(60_000, ShippingService::feeForDistance(null, 'car'));
    }

    public function test_phi_xe_may_khong_doi(): void
    {
        $this->assertSame(23_000, ShippingService::feeForDistance(2.15));
        $this->assertSame(35_000, ShippingService::feeForDistance(null));
    }

    public function test_quote_truyen_loai_xe_cho_vietmap(): void
    {
        $this->datMuc(1_000_000);
        $this->mock(VietmapService::class, function ($m) {
            $m->shouldReceive('distanceKm')->once()->with(null, 'x', 'car')->andReturn(5.0);
        });

        $this->assertSame(
            ['distance_km' => 5.0, 'fee' => 59_000, 'estimated' => false, 'vehicle' => 'car', 'car_threshold' => 1_000_000],
            app(ShippingService::class)->quote(null, 'x', 2_000_000)
        );
    }

    private function gia5km(): void
    {
        $this->mock(VietmapService::class, function ($m) {
            $m->shouldReceive('distanceKm')->andReturn(5.0);
        });
    }

    private function checkout(int $gia): \Illuminate\Testing\TestResponse
    {
        // is_sellable = 1: DB dev có thể đang ẩn mẫu chưa bán → checkout chặn
        $product = $this->makeProduct(['price' => \App\Services\PriceRaise::baseFor($gia), 'is_sellable' => 1]);
        $this->mock(\App\Services\PayOSService::class, function ($m) {
            $m->shouldReceive('newOrderCode')->andReturn(random_int(100000, 999999));
            $m->shouldReceive('createPaymentLink')->andReturn([
                'orderCode' => 1, 'checkoutUrl' => 'https://pay.payos.vn/web/1', 'qrCode' => 'QR', 'expiredAt' => null,
            ]);
        });

        return $this->postJson('/api/v1/checkout', [
            'customer_name' => 'Khách Test',
            'customer_phone' => '0905234678',
            'delivery_address' => '1 ABC, Đà Nẵng',
            'delivery_time' => now('Asia/Ho_Chi_Minh')->addDays(3)->setTime(10, 0)->format('Y-m-d H:i:s'),
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertOk();
    }

    public function test_checkout_don_lon_tinh_phi_o_to(): void
    {
        $this->datMuc(500_000);
        $this->gia5km();

        $this->assertSame(59_000, (int) $this->checkout(600_000)->json('data.shipping'));
    }

    public function test_checkout_don_nho_giu_xe_may(): void
    {
        $this->datMuc(500_000);
        $this->gia5km();

        $this->assertSame(ShippingService::feeForDistance(5.0), (int) $this->checkout(100_000)->json('data.shipping'));
    }

    public function test_quote_nhan_items(): void
    {
        $this->datMuc(500_000);
        $this->gia5km();
        $p = $this->makeProduct(['price' => \App\Services\PriceRaise::baseFor(300_000)]);

        $this->postJson('/api/v1/shipping/quote', ['address' => '1 ABC, Đà Nẵng', 'items' => [['product_id' => $p->id, 'quantity' => 2]]])
            ->assertOk()->assertJsonPath('data.vehicle', 'car')->assertJsonPath('data.fee', 59_000);
        $this->postJson('/api/v1/shipping/quote', ['address' => '1 ABC, Đà Nẵng'])
            ->assertOk()->assertJsonPath('data.vehicle', 'motorcycle');
    }

    public function test_don_xe_may_van_theo_vietmap_vehicle(): void
    {
        // Đơn thường không ép loại xe → VietmapService dùng VIETMAP_VEHICLE như trước khi có ô tô
        $this->datMuc(1_000_000);
        $this->mock(VietmapService::class, function ($m) {
            $m->shouldReceive('distanceKm')->once()->with(null, 'x', null)->andReturn(2.15);
        });

        $this->assertSame('motorcycle', app(ShippingService::class)->quote(null, 'x', 100_000)['vehicle']);
    }

    public function test_cart_subtotal_bo_dong_loi(): void
    {
        $p = $this->makeProduct(['price' => 300_000]);

        // Giá bán (có thể đang bật tăng giá ở DB dev) — giống Checkout
        $this->assertSame(2 * \App\Services\PriceRaise::apply(300_000), ShippingService::cartSubtotal([
            ['product_id' => $p->id, 'quantity' => 2],
            ['product_id' => 999_999_999, 'quantity' => 1],
        ]));
    }
}
