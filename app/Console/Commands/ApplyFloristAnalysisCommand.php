<?php

namespace App\Console\Commands;

use App\Services\RecipePriceSync;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Áp kết quả phân tích ảnh bó hoa cho nhiều sản phẩm một lần: công thức
 * (`product_ingredients`), phân tích nội bộ (`products.florist_analysis`) và mô tả
 * cho khách (`products.description`, chỉ khi file có).
 *
 * File JSON (đường dẫn trong storage/app/private): [{product_id, expect_recipe, recipe,
 * analysis, description?}], `recipe`/`expect_recipe` = [[tên nguyên liệu, số lượng], …].
 * `expect_recipe` là công thức lúc phân tích: công thức hiện tại khác thì BỎ QUA mẫu đó
 * (admin đã sửa sau), trừ khi --force. Tên nguyên liệu không có trong DB → bỏ qua mẫu.
 *
 * Trước khi ghi, lưu bản cũ vào storage/app/private/florist-analysis/<thời điểm>.json;
 * hoàn tác bằng --restore=<file đó>. Không chạm `updated_at` (xem PriceSuggestionFeature::apply).
 */
class ApplyFloristAnalysisCommand extends Command
{
    protected $signature = 'products:apply-florist-analysis
        {file? : File JSON trong storage/app/private}
        {--dry-run : Chỉ kiểm tra, không ghi}
        {--force : Ghi cả mẫu có công thức đã đổi so với lúc phân tích}
        {--restore= : Hoàn tác theo file backup (đường dẫn trong storage/app/private)}';

    protected $description = 'Ap cong thuc + phan tich bo hoa tu file JSON';

    public function handle(): int
    {
        if ($file = $this->option('restore')) {
            return $this->restore($file);
        }

        $items = json_decode(Storage::get((string) $this->argument('file')) ?? '', true);
        if (! is_array($items)) {
            $this->error('Không đọc được file JSON.');

            return self::FAILURE;
        }

        $ingIds = DB::table('ingredients')->pluck('id', 'name');
        $products = DB::table('products')->whereNull('deleted_at')
            ->whereIn('id', array_column($items, 'product_id'))->pluck('id')->flip();

        $ok = [];
        $skip = [];
        foreach ($items as $it) {
            $pid = (int) $it['product_id'];
            if (! isset($products[$pid])) {
                $skip[] = [$pid, 'không có / đã xoá'];

                continue;
            }
            $thieu = array_filter($it['recipe'], fn ($l) => ! isset($ingIds[$l[0]]));
            if ($thieu) {
                $skip[] = [$pid, 'thiếu nguyên liệu: '.implode(', ', array_column($thieu, 0))];

                continue;
            }
            if (! $this->option('force') && self::chuan($this->congThuc($pid)) !== self::chuan($it['expect_recipe'])) {
                $skip[] = [$pid, 'công thức đã đổi sau lúc phân tích'];

                continue;
            }
            $ok[] = $it;
        }

        $this->info(count($ok).' mẫu sẽ áp, '.count($skip).' mẫu bỏ qua.');
        if ($skip) {
            $this->table(['id', 'lý do'], $skip);
        }
        if ($this->option('dry-run') || ! $ok) {
            return self::SUCCESS;
        }

        $ids = array_map(fn ($it) => (int) $it['product_id'], $ok);
        $backup = [
            'at' => now()->toIso8601String(),
            'products' => DB::table('products')->whereIn('id', $ids)->get(['id', 'description', 'florist_analysis']),
            'product_ingredients' => DB::table('product_ingredients')->whereIn('product_id', $ids)->get(),
        ];
        $path = 'florist-analysis/'.now()->format('Y-m-d_His').'.json';
        Storage::put($path, json_encode($backup, JSON_UNESCAPED_UNICODE));

        DB::transaction(function () use ($ok, $ingIds) {
            foreach ($ok as $it) {
                $pid = (int) $it['product_id'];
                $sl = [];
                foreach ($it['recipe'] as [$ten, $q]) {
                    $sl[$ingIds[$ten]] = ($sl[$ingIds[$ten]] ?? 0) + (int) $q;
                }
                DB::table('product_ingredients')->where('product_id', $pid)->delete();
                DB::table('product_ingredients')->insert(array_map(fn ($iid) => [
                    'product_id' => $pid, 'ingredient_id' => $iid, 'quantity' => $sl[$iid],
                    'created_at' => now(), 'updated_at' => now(),
                ], array_keys($sl)));

                $cot = ['florist_analysis' => json_encode($it['analysis'] ?? null, JSON_UNESCAPED_UNICODE)];
                if (! empty($it['description'])) {
                    $cot['description'] = $it['description'];
                }
                DB::table('products')->where('id', $pid)->update($cot);
            }
        });

        // Công thức đổi → tính lại giá (nếu bật tự cập nhật) và ẩn/hiện theo còn hàng / thiếu giá
        $r = RecipePriceSync::afterChange($ids);
        $this->info('Đã áp '.count($ids).' mẫu · đổi giá '.$r['updated'].' · tắt bán '.count($r['hidden']).' · bật lại '.count($r['shown']));
        $this->info("Hoàn tác: php artisan products:apply-florist-analysis --restore={$path}");

        return self::SUCCESS;
    }

    private function restore(string $file): int
    {
        $b = json_decode(Storage::get($file) ?? '', true);
        if (! $b) {
            $this->error('Không đọc được file backup.');

            return self::FAILURE;
        }
        $ids = array_column($b['products'], 'id');

        DB::transaction(function () use ($b, $ids) {
            DB::table('product_ingredients')->whereIn('product_id', $ids)->delete();
            if ($b['product_ingredients']) {
                DB::table('product_ingredients')->insert($b['product_ingredients']);
            }
            foreach ($b['products'] as $p) {
                DB::table('products')->where('id', $p['id'])
                    ->update(['description' => $p['description'], 'florist_analysis' => $p['florist_analysis']]);
            }
        });
        RecipePriceSync::afterChange($ids);
        $this->info('Đã hoàn tác '.count($ids).' mẫu.');

        return self::SUCCESS;
    }

    /** @return array<int, array{0: string, 1: int}> */
    private function congThuc(int $pid): array
    {
        // Tên nguyên liệu đã xoá ghi giống ProductSuggestedPrices để so được với file phân tích
        return DB::table('product_ingredients as pi')->leftJoin('ingredients as i', 'i.id', '=', 'pi.ingredient_id')
            ->where('pi.product_id', $pid)->get(['pi.ingredient_id', 'i.name', 'pi.quantity'])
            ->map(fn ($r) => [$r->name ?? 'Nguyên liệu #'.$r->ingredient_id.' (đã xoá)', (int) $r->quantity])->all();
    }

    /** So công thức không phụ thuộc thứ tự dòng. */
    private static function chuan(array $lines): string
    {
        $l = array_map(fn ($x) => $x[0].'×'.(int) $x[1], $lines);
        sort($l);

        return implode('|', $l);
    }
}
