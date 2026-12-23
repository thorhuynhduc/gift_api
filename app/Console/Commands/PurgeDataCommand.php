<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PurgeDataCommand extends Command
{
    protected $signature = 'data:purge
        {--products : Chỉ xoá sản phẩm và dữ liệu liên quan}
        {--orders : Chỉ xoá đơn hàng và dữ liệu liên quan}
        {--contacts : Chỉ xoá liên hệ}
        {--force : Bỏ qua xác nhận}';

    protected $description = 'Xoá toàn bộ sản phẩm, đơn hàng, liên hệ (và dữ liệu liên quan). Không truyền cờ nào sẽ xoá cả ba.';

    private array $groups = [
        'products' => [
            'label'  => 'Sản phẩm',
            'count'  => 'products',
            'tables' => ['product_images', 'product_ingredients', 'category_product', 'product_tag', 'evaluates', 'products'],
        ],
        'orders' => [
            'label'  => 'Đơn hàng',
            'count'  => 'orders',
            'tables' => ['payments', 'order_items', 'orders'],
        ],
        'contacts' => [
            'label'  => 'Liên hệ',
            'count'  => 'contacts',
            'tables' => ['contacts'],
        ],
    ];

    public function handle(): int
    {
        $picked = array_keys(array_filter([
            'products' => (bool)$this->option('products'),
            'orders'   => (bool)$this->option('orders'),
            'contacts' => (bool)$this->option('contacts'),
        ]));

        // Không chọn cờ nào → xoá tất cả
        $targets = $picked ?: array_keys($this->groups);

        $this->warn('⚠  Sắp xoá VĨNH VIỄN dữ liệu sau (env: ' . app()->environment() . ' · DB: ' . DB::connection()->getDatabaseName() . '):');
        foreach ($targets as $t) {
            $g = $this->groups[$t];
            $this->line(sprintf('  • %-10s %d bản ghi', $g['label'], DB::table($g['count'])->count()));
        }

        if (!$this->option('force') && !$this->confirm('Xác nhận xoá? Hành động này KHÔNG thể hoàn tác.')) {
            $this->info('Đã huỷ.');

            return self::SUCCESS;
        }

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($targets as $t) {
                foreach ($this->groups[$t]['tables'] as $table) {
                    DB::table($table)->truncate();
                    $this->line("  ✓ Đã dọn bảng <comment>{$table}</comment>");
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info('✓ Hoàn tất.');

        return self::SUCCESS;
    }
}
