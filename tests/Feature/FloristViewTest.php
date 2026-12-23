<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Link xem đơn cho thợ (một link chung mỗi đơn, shop tự gửi qua Zalo/Telegram):
 * admin tạo/đổi link, thợ xem đơn không có tiền và tình trạng.
 */
class FloristViewTest extends TestCase
{
    use DatabaseTransactions;

    private function taoDon(): int
    {
        $this->actingAsAdmin();

        $id = $this->postJson('/api/v1/orders', [
            'customer_name' => 'Chị Lan', 'customer_phone' => '0905234678',
            'delivery_address' => '12 Bạch Đằng', 'delivery_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'card_message' => 'Chúc mừng sinh nhật', 'note' => 'Gói giấy kraft',
            'items' => [['product_id' => $this->makeProduct(['name' => 'Bó hồng đỏ', 'price' => 500000])->id, 'quantity' => 2]],
        ])->assertOk()->json('data.id');
        // Form lên đơn admin không có ô lời thiệp → ghi thẳng như đơn website
        DB::table('orders')->where('id', $id)->update(['card_message' => 'Chúc mừng sinh nhật', 'note' => 'Gói giấy kraft']);

        return $id;
    }

    private function taoLink(int $id, bool $doi = false)
    {
        return $this->postJson("/api/v1/orders/{$id}/florist-link", $doi ? ['rotate' => true] : []);
    }

    public function test_admin_tao_link_va_lan_sau_giu_nguyen(): void
    {
        $id = $this->taoDon();
        $a = $this->taoLink($id)->assertOk()->json('data');
        $b = $this->taoLink($id)->assertOk()->json('data');

        $this->assertSame(40, strlen($a['token']));
        $this->assertSame($a['token'], $b['token']);
        $this->assertStringEndsWith('/don-tho/'.$a['token'], $a['url']);
    }

    public function test_doi_link_thi_link_cu_het_dung(): void
    {
        $id = $this->taoDon();
        $cu = $this->taoLink($id)->json('data.token');
        $moi = $this->taoLink($id, doi: true)->json('data.token');

        $this->assertNotSame($cu, $moi);
        $this->getJson("/api/v1/florist-view/{$cu}")->assertStatus(404);
        $this->getJson("/api/v1/florist-view/{$moi}")->assertOk();
    }

    public function test_tho_xem_don_khong_co_tien_va_tinh_trang(): void
    {
        $id = $this->taoDon();
        $token = $this->taoLink($id)->json('data.token');

        $res = $this->getJson("/api/v1/florist-view/{$token}")->assertOk();
        $d = $res->json('data');

        $this->assertSame($id, $d['order']['id']);
        $this->assertSame('Chị Lan', $d['order']['customer_name']);
        $this->assertSame('0905234678', $d['order']['customer_phone']);
        $this->assertSame('12 Bạch Đằng', $d['order']['delivery_address']);
        $this->assertSame('Chúc mừng sinh nhật', $d['order']['card_message']);
        $this->assertSame('Bó hồng đỏ', $d['order']['items'][0]['name']);
        $this->assertSame(2, $d['order']['items'][0]['quantity']);
        $this->assertFalse($d['cancelled']);

        // Không lộ tiền, thanh toán, tình trạng, uuid của khách
        $json = $res->getContent();
        foreach (['total_amount', 'price', 'deposit', 'payment', 'order_status', 'uuid', 'shipping_fee'] as $khoa) {
            $this->assertStringNotContainsString('"'.$khoa, $json, $khoa);
        }
    }

    public function test_don_da_huy_bao_cho_tho(): void
    {
        $id = $this->taoDon();
        $token = $this->taoLink($id)->json('data.token');
        DB::table('orders')->where('id', $id)->update(['order_status' => 'cancelled']);

        $this->assertTrue($this->getJson("/api/v1/florist-view/{$token}")->json('data.cancelled'));
    }

    public function test_link_sai_404_va_bien_tap_khong_tao_duoc(): void
    {
        $this->getJson('/api/v1/florist-view/'.str_repeat('x', 40))->assertStatus(404);

        $id = $this->taoDon();
        $this->actingAsEditor();
        $this->taoLink($id)->assertStatus(403);
    }

    public function test_token_khong_lo_o_api_khac(): void
    {
        $id = $this->taoDon();
        $this->taoLink($id);
        $uuid = DB::table('orders')->where('id', $id)->value('uuid');

        // Trang theo dõi của khách không được mang link của thợ
        $this->assertStringNotContainsString('florist_view_token', $this->getJson("/api/v1/orders/track/{$uuid}")->getContent());
        // Admin xem chi tiết đơn thì có
        $this->assertNotNull($this->getJson("/api/v1/orders/{$id}")->json('data.florist_view_token'));
    }
}
