<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_does_not_create_users_or_devices_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        (new DatabaseSeeder)->run();

        $this->assertSame(0, User::count());
        $this->assertSame(0, Device::count());
    }

    public function test_demo_seeder_creates_the_local_admin_in_testing(): void
    {
        (new DatabaseSeeder)->run();

        $this->assertDatabaseHas('users', [
            'username' => 'boss',
            'role' => User::ROLE_ADMIN,
        ]);
    }
}
