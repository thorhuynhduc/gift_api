<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // available_days: ["Mon","Tue","Wed","Thu","Fri","Sat","Sun"]
            $table->json('available_days')->nullable()->after('role');
            // shift_role: senior (Thợ chính) | junior (Thợ phụ)
            $table->string('shift_role')->nullable()->after('available_days');
            // personality_type: introvert | extrovert
            $table->string('personality_type')->nullable()->after('shift_role');
            // sensitivity_level: 1-5
            $table->tinyInteger('sensitivity_level')->default(3)->after('personality_type');
            // attendance_score: 0.0 - 1.0
            $table->float('attendance_score', 3, 2)->default(1.0)->after('sensitivity_level');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'available_days',
                'shift_role',
                'personality_type',
                'sensitivity_level',
                'attendance_score',
            ]);
        });
    }
};
