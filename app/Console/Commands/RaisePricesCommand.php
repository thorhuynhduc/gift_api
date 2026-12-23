<?php

namespace App\Console\Commands;

use App\Services\PriceRaise;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * ĐÃ THAY BẰNG CÔNG TẮC: từ migration 2026_10_23_000008 giá trong DB là giá gốc,
 * website tự cộng bậc khi bật (App\Services\PriceRaise). Chỉ giữ lệnh này cho
 * --rollback và để tra lịch sử — đừng chạy tăng giá thật nữa, sẽ cộng hai lần.
 *
 * Tăng giá niêm yết (`products.price`) theo bậc — đợt tăng giá 23/10/2026:
 *
 *   ≤ 300.000₫              +50.000₫
 *   > 300.000₫ – 600.000₫   +100.000₫
 *   > 600.000₫ – 1.000.000₫ +150.000₫
 *   > 1.000.000₫            +200.000₫
 *
 * Mẫu giá dưới 1.000₫ là giá tạm chưa nhập (đang để 1₫) → bỏ qua.
 *
 * Giá cũ được lưu ra storage/app/price-backups/<tag>.json trước khi sửa; file
 * đó cũng là chốt chặn: chạy lại cùng tag sẽ bị từ chối, không thì giá bị cộng
 * hai lần. Hoàn tác: --rollback=<tag>.
 */
class RaisePricesCommand extends Command
{
    protected $signature = 'products:raise-prices
        {--tag=2026-10-23 : Ten dot tang gia (ten file sao luu)}
        {--dry-run : Chi in ra, khong sua DB}
        {--rollback= : Tra gia ve theo file sao luu cua dot nay}';

    protected $description = 'Tang gia san pham theo bac (+50k/+100k/+150k/+200k), co sao luu va hoan tac';

    public function handle(): int
    {
        if ($tag = $this->option('rollback')) {
            return $this->rollback($tag);
        }

        // Đã chuyển sang công tắc: giá DB là giá gốc, cộng thêm lần nữa là tăng hai lần
        if (DB::table('settings')->where('type', PriceRaise::SETTING_TYPE)->exists()) {
            $this->error('Tăng giá giờ bật/tắt ở admin (Cài đặt website) — lệnh này không tăng giá nữa.');

            return self::FAILURE;
        }

        $tag = $this->option('tag');
        $file = $this->backupPath($tag);

        if (is_file($file)) {
            $this->error("Đợt {$tag} đã chạy (có {$file}) — chạy lại sẽ cộng giá hai lần.");

            return self::FAILURE;
        }

        $rows = DB::table('products')->whereNull('deleted_at')->orderBy('id')->get(['id', 'name', 'price']);
        $doi = [];
        $dem = [];

        foreach ($rows as $r) {
            $cu = (int) $r->price;
            if ($cu < PriceRaise::GIA_TAM) {
                $dem['bỏ qua (giá tạm)'] = ($dem['bỏ qua (giá tạm)'] ?? 0) + 1;

                continue;
            }

            $cong = self::congThem($cu);
            $doi[] = ['id' => $r->id, 'name' => $r->name, 'old' => $cu, 'new' => $cu + $cong];
            $nhan = '+'.number_format($cong, 0, ',', '.');
            $dem[$nhan] = ($dem[$nhan] ?? 0) + 1;
        }

        foreach ($dem as $nhan => $n) {
            $this->line(sprintf('  %-20s %d mẫu', $nhan, $n));
        }
        foreach (array_slice($doi, 0, 8) as $d) {
            $this->line(sprintf('  #%d %s: %s → %s', $d['id'], $d['name'], number_format($d['old'], 0, ',', '.'), number_format($d['new'], 0, ',', '.')));
        }

        if ($this->option('dry-run')) {
            $this->info('Chạy thử — chưa sửa gì. '.count($doi).' mẫu sẽ đổi giá.');

            return self::SUCCESS;
        }

        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
        file_put_contents($file, json_encode($doi, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        DB::transaction(function () use ($doi) {
            foreach ($doi as $d) {
                DB::table('products')->where('id', $d['id'])->update(['price' => $d['new'], 'updated_at' => now()]);
            }
        });

        $this->info('Đã tăng giá '.count($doi)." mẫu. Sao lưu: {$file}");

        return self::SUCCESS;
    }

    /** Bậc tăng giá dùng chung với PriceRaise (công tắc ở admin). */
    public static function congThem(int $gia): int
    {
        return PriceRaise::congThem($gia);
    }

    private function rollback(string $tag): int
    {
        $file = $this->backupPath($tag);
        if (! is_file($file)) {
            $this->error("Không có file sao lưu {$file}");

            return self::FAILURE;
        }

        $doi = json_decode((string) file_get_contents($file), true);
        $boQua = 0;

        DB::transaction(function () use ($doi, &$boQua) {
            foreach ($doi as $d) {
                // Chỉ trả về giá cũ nếu giá chưa bị ai sửa tay sau đợt tăng
                $n = DB::table('products')->where('id', $d['id'])->where('price', $d['new'])
                    ->update(['price' => $d['old'], 'updated_at' => now()]);
                $boQua += $n ? 0 : 1;
            }
        });

        rename($file, $file.'.rolled-back-'.now()->format('YmdHis'));
        $this->info('Đã trả giá về như trước đợt '.$tag.($boQua ? " ({$boQua} mẫu đã bị sửa tay sau đó — giữ nguyên)" : '').'.');

        return self::SUCCESS;
    }

    private function backupPath(string $tag): string
    {
        return storage_path('app/price-backups/'.preg_replace('/[^\w.-]/', '_', $tag).'.json');
    }
}
