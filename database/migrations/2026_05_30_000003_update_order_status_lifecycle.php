<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('order_status', 30)->default('new')->change();
        });

        DB::table('orders')->where('order_status', 'received')->update(['order_status' => 'new']);
        DB::table('orders')->where('order_status', 'processed')->update(['order_status' => 'preparing']);
    }

    public function down(): void
    {
        DB::table('orders')->where('order_status', 'new')->update(['order_status' => 'received']);
        DB::table('orders')->whereIn('order_status', ['confirmed', 'assigned', 'preparing'])
            ->update(['order_status' => 'processed']);
        DB::table('orders')->whereIn('order_status', ['completed', 'cancelled', 'refunded'])
            ->update(['order_status' => 'delivered']);

        Schema::table('orders', function (Blueprint $table) {
            $table->enum('order_status', ['received', 'processed', 'delivering', 'delivered'])
                ->default('received')->change();
        });
    }
};
