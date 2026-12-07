<?php

use App\Models\Device;
use App\Models\Transaction;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('dashboard shows real counts and amounts, not hardcoded numbers', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Device::factory()->create(['repair_status' => 'completed', 'amount' => 2000]);
    Device::factory()->create(['repair_status' => 'pending', 'amount' => 500]);
    Device::factory()->create(['repair_status' => 'pending', 'amount' => 300]);

    $response = $this->actingAs($admin)->get('/dashboard');

    $response->assertOk();
    $response->assertSee('2,000.00');
    $response->assertSee('Recent orders');
    $response->assertDontSee('Consulting Project A');
    $response->assertDontSee('FRP [USB]');
});

test('dashboard shows the admin users section only to admins', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $staff = User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($admin)->get('/dashboard')->assertSee('Users');
    $this->actingAs($staff)->get('/dashboard')->assertDontSee('Users');
});

test('dashboard shows recorded payments', function () {
    $user = User::factory()->create(['role' => 'hardware_technician']);
    $device = Device::factory()->create(['assigned_to' => $user->id]);
    Transaction::create(['device_id' => $device->id, 'type' => 'deposit', 'amount' => 1000, 'payment_method' => 'Cash']);

    $response = $this->actingAs($user)->get('/dashboard');

    $response->assertOk();
    $response->assertSee('Payments recorded');
    $response->assertSee('1,000 ETB');
});

test('any logged in user can print an order, guests cannot', function () {
    $staff = User::factory()->create(['role' => 'hardware_technician']);
    $device = Device::factory()->create(['client_name' => 'Miki Test', 'amount' => 1500, 'assigned_to' => $staff->id]);

    $this->get("/devices/print/{$device->id}")->assertRedirect('/login');

    $response = $this->actingAs($staff)->get("/devices/print/{$device->id}");

    $response->assertOk();
    $response->assertSee($device->order_number);
    $response->assertSee('Miki Test');
    $response->assertSee('1,500.00');
    $response->assertSee('Print this order');
    $response->assertSee('Please bring this receipt');
});
