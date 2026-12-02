<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            ServiceSeeder::class,
        ]);

        // Sample doctor and patient logins for testing on your own computer only.
        if (app()->isLocal()) {
            $this->call(DemoAccountsSeeder::class);
        }
    }
}
