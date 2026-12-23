<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Cot email NOT NULL khong default nhung khong form FE nao gui email -> moi
// lan submit /contacts deu loi SQL (insert fail), form van hien "Da gui" do
// FE catch loi im lang. Chuyen thanh nullable de khop voi du lieu thuc te.
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE contacts MODIFY email VARCHAR(255) NULL DEFAULT NULL');
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE contacts MODIFY email VARCHAR(255) NOT NULL DEFAULT ''");
    }
};
