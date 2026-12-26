<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        // Demo data is for local development and tests only. Never seed a
        // known demo admin or demo devices into staging or production.

        User::factory()->create([
            'name' => 'The Phone Boss',
            'username' => 'boss',
            'email' => 'boss@shop.com',
            'password' => env('SEED_ADMIN_PASSWORD') ?: 'password',
            'role' => User::ROLE_ADMIN,
        ]);
        $this->call([
            DeviceSeeder::class,
        ]);
    }
}
