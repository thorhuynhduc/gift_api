<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->bigInteger('flower_source_id')->nullable()->default(null);
            $table->timestamp('last_updated_at')->nullable()->default(null);

            $table->index('flower_source_id');
        });
    }

    public function down(): void
    {
        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropIndex(['flower_source_id']);
            $table->dropColumn('flower_source_id', 'last_updated_at');
        });
    }
};
