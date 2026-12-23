<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->string('device', 16)->nullable()->after('is_bot');
            $table->string('browser', 32)->nullable()->after('device');
            $table->string('os', 32)->nullable()->after('browser');
            $table->string('ip', 45)->nullable()->after('os');
            $table->string('country', 64)->nullable()->after('ip');
            $table->string('city', 64)->nullable()->after('country');
            $table->index('ip');
        });
    }

    public function down(): void
    {
        Schema::table('page_views', function (Blueprint $table) {
            $table->dropIndex(['ip']);
            $table->dropColumn(['device', 'browser', 'os', 'ip', 'country', 'city']);
        });
    }
};
