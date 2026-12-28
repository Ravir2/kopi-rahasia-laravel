<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) config('kopi.admin.email', 'admin@kopirahasia.test');
        $name = (string) config('kopi.admin.name', 'Admin Kopi Rahasia');
        $password = (string) config('kopi.admin.password', '');

        $admin = User::query()->where('email', $email)->first();

        if (! $admin) {
            if (trim($password) === '' || mb_strlen($password) < 8) {
                throw new \RuntimeException(
                    'SEED_ADMIN_PASSWORD wajib diatur pada file .env (minimal 8 karakter) sebelum membuat akun admin baru.'
                );
            }

            $admin = new User([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $admin->email_verified_at = now();
            $admin->assignRole(UserRole::Admin);
            $admin->is_active = true;
            $admin->save();

            return;
        }

        $admin->assignRole(UserRole::Admin);
        $admin->is_active = true;
        $admin->save();
    }
}
