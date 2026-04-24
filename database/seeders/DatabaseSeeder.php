<?php

namespace Database\Seeders;

use App\Models\GlobalSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── Super Admin ───────────────────────────────────────
        User::updateOrCreate(
            ['email' => 'superadmin@ujian.com'],
            [
                'name'        => 'Super Administrator',
                'password'    => Hash::make('password'),
                'role'        => 'super_admin',
                'is_active'   => true,
                'institution' => null,
            ]
        );

        // ── Admin Contoh ──────────────────────────────────────
        User::updateOrCreate(
            ['email' => 'admin@ujian.com'],
            [
                'name'        => 'Admin Contoh',
                'password'    => Hash::make('password'),
                'role'        => 'admin',
                'is_active'   => true,
                'institution' => 'Lembaga Contoh',
            ]
        );

        // ── Global Settings ───────────────────────────────────
        foreach (GlobalSetting::$defaults as $key => $data) {
            GlobalSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value'       => $data['value'],
                    'type'        => $data['type'],
                    'description' => $data['description'],
                ]
            );
        }

        $this->command->info('✅ Seeder selesai!');
        $this->command->info('   Super Admin → superadmin@ujian.com / password');
        $this->command->info('   Admin       → admin@ujian.com / password');
        $this->command->warn('   ⚠️  Segera ganti password setelah login pertama!');
    }
}