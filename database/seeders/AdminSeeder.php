<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Tạo 1 tài khoản quản trị từ .env — KHÔNG ghi cứng mật khẩu trong code.
     *   SEED_ADMIN_EMAIL=...
     *   SEED_ADMIN_PASSWORD=...   (tối thiểu 10 ký tự)
     */
    public function run(): void
    {
        $email = env('SEED_ADMIN_EMAIL');
        $password = env('SEED_ADMIN_PASSWORD');

        if (! $email || ! $password || strlen($password) < 10) {
            throw new RuntimeException('Cần đặt SEED_ADMIN_EMAIL và SEED_ADMIN_PASSWORD (>= 10 ký tự) trong .env trước khi seed.');
        }

        DB::table('users')->updateOrInsert(['email' => $email], [
            'name' => 'Admin Quà Tết',
            'email' => $email,
            'password' => bcrypt($password),
            'full_name' => 'Quản trị viên',
            'address' => '',
            'is_allow_notification' => 1,
            'phone' => '',
            'init_password' => null,
            'role' => \App\Services\RolePermissions::ADMIN,
            'status' => 'active',
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Không in mật khẩu ra màn hình
        $this->command->info("AdminSeeder: đã tạo/cập nhật tài khoản quản trị {$email}.");
    }
}
