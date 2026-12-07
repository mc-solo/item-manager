<?php

use App\Models\Device;
use App\Models\Transaction;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('assigned technician can start a repair from the detail page, reception cannot', function () {
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $reception = User::factory()->create(['role' => 'reception']);
    $device = Device::factory()->create(['repair_status' => 'pending', 'assigned_to' => $tech->id]);

    $this->actingAs($reception)->post("/devices/{$device->id}/status", ['repair_status' => 'in_progress'])->assertForbidden();
    expect($device->fresh()->repair_status)->toBe('pending');

    $this->actingAs($tech)->post("/devices/{$device->id}/status", ['repair_status' => 'in_progress'])->assertRedirect();
    expect($device->fresh()->repair_status)->toBe('in_progress');
});

test('admin can mark a completed order delivered, but completed is not accepted on the status route', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create(['repair_status' => 'completed']);

    $this->actingAs($admin)->post("/devices/{$device->id}/status", ['repair_status' => 'completed'])->assertSessionHasErrors('repair_status');
    expect($device->fresh()->repair_status)->toBe('completed');

    $this->actingAs($admin)->post("/devices/{$device->id}/status", ['repair_status' => 'delivered'])->assertRedirect();
    expect($device->fresh()->repair_status)->toBe('delivered');
});

test('order detail page shows payments, remaining amount and the quick actions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create(['repair_status' => 'pending', 'amount' => 1000]);
    Transaction::create(['device_id' => $device->id, 'type' => 'deposit', 'amount' => 400]);

    $this->actingAs($admin)->get("/devices/show/{$device->id}")
        ->assertOk()
        ->assertSee('Payments')
        ->assertSee('Paid so far')
        ->assertSee('400.00')
        ->assertSee('Remaining')
        ->assertSee('600.00')
        ->assertSee('Start repair')
        ->assertSee('tel:'.$device->client_number)
        ->assertSee('bg-red-600')
        ->assertDontSee("return confirm('Are you sure");
});

test('devices page has one add order button and a simple modal with no status select', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $content = $this->actingAs($admin)->get('/devices/index')->assertOk()->getContent();

    expect(substr_count($content, 'Add order'))->toBe(1);
    expect($content)->toContain('More details (optional)')
        ->not->toContain('name="repair_status"')
        ->not->toContain('fixed inset-x-0 bottom-0');
});

test('api detail already returns payments and the status endpoint accepts delivered', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create(['repair_status' => 'completed', 'amount' => 1000]);
    Transaction::create(['device_id' => $device->id, 'type' => 'deposit', 'amount' => 400]);

    Sanctum::actingAs($admin);
    $this->getJson("/api/v1/devices/{$device->id}")
        ->assertOk()
        ->assertJsonPath('data.transactions.0.amount', 400)
        ->assertJsonPath('data.transactions.0.type', 'deposit');

    $this->patchJson("/api/v1/devices/{$device->id}/status", ['repair_status' => 'delivered'])
        ->assertOk()
        ->assertJsonPath('data.repair_status', 'delivered');
});

test('a payment can be recorded from the order detail page and the dashboard totals move', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create(['repair_status' => 'completed', 'amount' => 1000]);

    $this->actingAs($admin)->post("/devices/{$device->id}/payments", [
        'amount' => '1000',
        'type' => 'cash',
        'payment_method' => 'Telebirr',
    ])->assertRedirect();

    $this->assertDatabaseHas('transactions', [
        'device_id' => $device->id,
        'amount' => 1000,
        'type' => 'cash',
        'payment_method' => 'Telebirr',
    ]);

    $this->actingAs($admin)->get("/devices/show/{$device->id}")->assertOk()
        ->assertSee('1,000.00')
        ->assertSee('Telebirr')
        ->assertSee('Fully paid.');

    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Payments recorded')
        ->assertSee('1,000.00');
});

test('reception cannot record a payment on an order they cannot edit', function () {
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $reception = User::factory()->create(['role' => 'reception']);
    $device = Device::factory()->create(['repair_status' => 'pending', 'amount' => 1000, 'assigned_to' => $tech->id]);

    $this->actingAs($reception)->post("/devices/{$device->id}/payments", [
        'amount' => '500',
        'type' => 'cash',
    ])->assertForbidden();

    $this->assertDatabaseCount('transactions', 0);
});
