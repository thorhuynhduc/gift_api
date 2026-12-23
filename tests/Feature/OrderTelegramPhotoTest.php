<?php

namespace Tests\Feature;

use App\Jobs\InviteFloristsJob;
use App\Jobs\NotifyNewOrderJob;
use Core\Models\Florist;
use Core\Models\ProductImage;
use Core\Models\Setting;
use Core\Models\TelegramSetting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

/**
 * Tin Telegram báo đơn mới kèm ảnh mẫu: báo nhóm shop (NotifyNewOrderJob) và
 * tin mời thợ (FloristDispatcher). Telegram giả lập bằng Http::fake.
 */
class OrderTelegramPhotoTest extends TestCase
{
    use DatabaseTransactions;

    private const NHOM = '-100999';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        TelegramSetting::updateOrCreate(['key' => 'bot_token'], ['value' => 'TEST-TOKEN']);
        TelegramSetting::updateOrCreate(['key' => 'group_chat_id'], ['value' => self::NHOM]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);
        Cache::flush();
        // Mặc định tắt mời thợ như production; test mời thợ tự bật lại
        $this->coMoiTho(false);
    }

    private function coMoiTho(bool $bat): void
    {
        Setting::updateOrCreate(['type' => InviteFloristsJob::AUTO_INVITE_FLAG], ['value' => $bat ? '1' : '0']);
    }

    /** Sản phẩm có một ảnh JPEG thật trên disk giả. */
    private function sanPhamCoAnh(string $ten = 'Bó hồng đỏ'): int
    {
        $p = $this->makeProduct(['name' => $ten, 'price' => 100000]);
        $img = imagecreatetruecolor(40, 40);
        ob_start();
        imagejpeg($img);
        $path = 'products/test-'.uniqid().'.jpg';
        Storage::put($path, ob_get_clean());
        ProductImage::create(['product_id' => $p->id, 'uuid' => (string) Uuid::uuid4(), 'name' => 'a.jpg',
            'extension' => 'jpg', 'path' => $path, 'path_medium' => $path, 'key' => $path, 'is_video' => 0]);

        return $p->id;
    }

    private function taoDon(array $items): int
    {
        $this->actingAsAdmin();

        return $this->postJson('/api/v1/orders', [
            'customer_name' => 'Chị Lan', 'customer_phone' => '0905234678',
            'delivery_address' => '12 Bạch Đằng', 'delivery_time' => now()->addDay()->format('Y-m-d H:i:s'),
            'items' => $items,
        ])->assertOk()->json('data.id');
    }

    /** @return list<array{method: string, chat: string, body: string}> */
    private function daGui(): array
    {
        return collect(Http::recorded())->map(fn ($r) => [
            'method' => basename(parse_url($r[0]->url(), PHP_URL_PATH)),
            'chat' => (string) ($r[0]->data()['chat_id'] ?? collect($r[0]->data())->firstWhere('name', 'chat_id')['contents'] ?? ''),
            // Tin chữ gửi JSON (chữ Việt bị escape) → so trên dữ liệu đã giải mã
            'body' => $r[0]->isJson() ? json_encode($r[0]->data(), JSON_UNESCAPED_UNICODE) : $r[0]->body(),
        ])->values()->all();
    }

    public function test_don_moi_bao_nhom_kem_anh_du_tat_moi_tho(): void
    {
        $id = $this->taoDon([['product_id' => $this->sanPhamCoAnh(), 'quantity' => 1]]);

        $nhom = collect($this->daGui())->where('chat', self::NHOM)->values();
        $this->assertSame(['sendMessage', 'sendPhoto'], $nhom->pluck('method')->all());
        $this->assertStringContainsString('ĐƠN MỚI #'.$id, $nhom[0]['body']);
        $this->assertStringContainsString('Bó hồng đỏ', $nhom[1]['body']);
    }

    public function test_nhieu_mau_gui_album(): void
    {
        $this->taoDon([
            ['product_id' => $this->sanPhamCoAnh('Mẫu A'), 'quantity' => 1],
            ['product_id' => $this->sanPhamCoAnh('Mẫu B'), 'quantity' => 2],
        ]);

        $anh = collect($this->daGui())->where('chat', self::NHOM)->firstWhere('method', 'sendMediaGroup');
        $this->assertNotNull($anh);
        $this->assertStringContainsString('Mẫu A', $anh['body']);
        $this->assertStringContainsString('Mẫu B', $anh['body']);
    }

    public function test_mau_khong_anh_chi_gui_tin_chu(): void
    {
        $p = $this->makeProduct(['price' => 100000]);
        $this->taoDon([['product_id' => $p->id, 'quantity' => 1]]);

        $nhom = collect($this->daGui())->where('chat', self::NHOM);
        $this->assertSame(['sendMessage'], $nhom->pluck('method')->values()->all());
    }

    public function test_bao_nhom_mot_lan_du_job_chay_lai(): void
    {
        $id = $this->taoDon([['product_id' => $this->sanPhamCoAnh(), 'quantity' => 1]]);
        NotifyNewOrderJob::dispatchSync($id);

        $tin = collect($this->daGui())->where('chat', self::NHOM)->where('method', 'sendMessage');
        $this->assertCount(1, $tin);
    }

    public function test_moi_tho_gui_anh_truoc_tin_co_nut(): void
    {
        Florist::query()->update(['status' => 'inactive']);
        Florist::create(['uuid' => (string) Uuid::uuid4(), 'name' => 'Thợ Test', 'phone' => '0900000001',
            'telegram_chat_id' => '777', 'status' => 'active']);
        $this->coMoiTho(true);

        $this->taoDon([['product_id' => $this->sanPhamCoAnh(), 'quantity' => 1]]);

        $tho = collect($this->daGui())->where('chat', '777')->values();
        $this->assertSame('sendPhoto', $tho[0]['method']);
        $this->assertSame('sendMessage', $tho[1]['method']);
        $this->assertStringContainsString('Xem đơn', $tho[1]['body']);
    }
}
