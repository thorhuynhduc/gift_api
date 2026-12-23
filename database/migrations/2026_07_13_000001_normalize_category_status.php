<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Dữ liệu cũ lẫn 3 giá trị: 'active' (default migration), 'actived' (typo seeder), '1' (StoreFeature)
    public function up(): void
    {
        DB::table('categories')
            ->whereNotIn('status', ['inactive'])
            ->update(['status' => 'active']);
    }

    public function down(): void {}
};
