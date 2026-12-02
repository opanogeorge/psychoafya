<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Creates (or updates) the first admin account.
     * Set ADMIN_EMAIL / ADMIN_PASSWORD in .env before seeding, and change the
     * password after first login on a live server.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@psychoafia.test');

        $user = User::firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => $user->name ?: 'Administrator',
            'password' => Hash::make(env('ADMIN_PASSWORD', 'ChangeMe@2026')),
            'is_admin' => true,
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ])->save();

        $this->command?->info("Admin account ready: {$email}");
    }
}
