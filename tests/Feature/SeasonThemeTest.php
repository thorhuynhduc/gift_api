<?php

namespace Tests\Feature;

use App\Services\SeasonTheme;
use Core\Models\Setting;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SeasonThemeTest extends TestCase
{
    use DatabaseTransactions;

    private function dong(): Setting
    {
        return Setting::query()->where('type', SeasonTheme::TYPE)->firstOrFail();
    }

    private function cauHinh(array $doi = []): string
    {
        return json_encode(array_replace_recursive(SeasonTheme::macDinh(), $doi), JSON_UNESCAPED_UNICODE);
    }

    public function test_migration_tao_san_dong_tat_va_cong_khai(): void
    {
        // Giá trị migration ghi vào là TẮT; dòng trong DB thì admin có thể đã đổi, chỉ cần hợp lệ
        $this->assertSame('off', SeasonTheme::macDinh()['mode']);
        $this->assertNull(SeasonTheme::loi(json_encode(SeasonTheme::macDinh())));
        $this->assertNull(SeasonTheme::loi($this->dong()->value));

        // Website đọc qua GET /settings công khai
        $types = collect($this->getJson('/api/v1/settings')->assertOk()->json('data'))->pluck('type');
        $this->assertContains(SeasonTheme::TYPE, $types);
    }

    public function test_admin_luu_duoc_json_hop_le_dai_hon_255_ky_tu(): void
    {
        $this->actingAsAdmin();
        $cau = str_repeat('Đặt hoa Noel trước 24/12 ', 6); // ~150 ký tự
        $value = $this->cauHinh(['mode' => 'auto', 'noel' => ['notice_vi' => $cau, 'notice_en' => $cau]]);
        $this->assertGreaterThan(255, mb_strlen($value));

        $this->putJson('/api/v1/settings/'.$this->dong()->id, ['value' => $value])->assertOk();
        $this->assertSame('auto', json_decode($this->dong()->fresh()->value, true)['mode']);
    }

    public function test_tu_choi_du_lieu_sai(): void
    {
        $this->actingAsAdmin();
        $id = $this->dong()->id;

        foreach ([
            'khong-phai-json',
            $this->cauHinh(['mode' => 'hallowen']),
            $this->cauHinh(['noel' => ['from' => '2026-12-31', 'to' => '2026-12-01']]),
            $this->cauHinh(['tet' => ['from' => '06/02/2027']]),
            $this->cauHinh(['mode' => 'auto', 'tet' => ['to' => '']]),
            $this->cauHinh(['noel' => ['category_id' => 999999]]),
            $this->cauHinh(['noel' => ['notice_vi' => str_repeat('a', 161)]]),
        ] as $value) {
            $this->putJson("/api/v1/settings/$id", ['value' => $value])->assertUnprocessable();
        }

        // Không né được bằng cách gửi type khác
        $this->putJson("/api/v1/settings/$id", ['type' => 'other', 'value' => 'abc'])->assertUnprocessable();
    }

    public function test_khong_tao_dong_trung(): void
    {
        $this->actingAsAdmin();
        $this->postJson('/api/v1/settings', ['type' => SeasonTheme::TYPE, 'value' => $this->cauHinh()])
            ->assertUnprocessable();
    }
}
