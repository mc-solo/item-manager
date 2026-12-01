<?php

use App\Models\QuickOrder;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create(['role' => 'admin']);
    $this->tech = User::factory()->create(['role' => 'hardware_technician']);
});

test('api lists quick orders with completed by and payment method', function () {
    QuickOrder::create([
        'description' => 'USB cable work',
        'task_type' => 'USB',
        'payment_method' => 'Telebirr',
        'amount' => 200,
        'user_id' => $this->tech->id,
        'completed_by_id' => $this->admin->id,
    ]);

    Sanctum::actingAs($this->admin); $this->getJson('/api/v1/quick-orders')
        ->assertOk()
        ->assertJsonPath('data.0.description', 'USB cable work')
        ->assertJsonPath('data.0.task_type', 'USB')
        ->assertJsonPath('data.0.payment_method', 'Telebirr')
        ->assertJsonPath('data.0.amount', 200)
        ->assertJsonPath('data.0.recorded_by', $this->tech->name)
        ->assertJsonPath('data.0.completed_by', $this->admin->name)
        ->assertJsonPath('meta.total', 1);
});

test('api registers a quick order', function () {
    Sanctum::actingAs($this->tech); $this->postJson('/api/v1/quick-orders', [
        'description' => 'Copied music to USB',
        'task_type' => 'USB',
        'payment_method' => 'CBE',
        'completed_by_id' => $this->tech->id,
        'amount' => 300,
    ])->assertCreated()
        ->assertJsonPath('data.description', 'Copied music to USB')
        ->assertJsonPath('data.payment_method', 'CBE')
        ->assertJsonPath('data.completed_by', $this->tech->name);

    $this->assertDatabaseHas('quick_orders', [
        'description' => 'Copied music to USB',
        'payment_method' => 'CBE',
        'amount' => 300,
        'user_id' => $this->tech->id,
        'completed_by_id' => $this->tech->id,
    ]);
});

test('api validates quick order fields', function () {
    Sanctum::actingAs($this->tech); $this->postJson('/api/v1/quick-orders', [
        'description' => '',
        'task_type' => 'Nope',
        'payment_method' => 'Card',
        'completed_by_id' => 99999,
        'amount' => -5,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['description', 'task_type', 'payment_method', 'completed_by_id', 'amount']);
});

test('api deletes a quick order only for an admin', function () {
    $quickOrder = QuickOrder::create([
        'description' => 'USB cable work',
        'task_type' => 'USB',
        'payment_method' => 'Cash',
        'amount' => 200,
        'user_id' => $this->tech->id,
        'completed_by_id' => $this->tech->id,
    ]);

    Sanctum::actingAs($this->tech); $this->deleteJson("/api/v1/quick-orders/{$quickOrder->id}")
        ->assertForbidden();
    $this->assertDatabaseHas('quick_orders', ['id' => $quickOrder->id]);

    Sanctum::actingAs($this->admin); $this->deleteJson("/api/v1/quick-orders/{$quickOrder->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Quick order deleted.');
    $this->assertDatabaseMissing('quick_orders', ['id' => $quickOrder->id]);
});

test('api blocks quick orders without the toggles', function () {
    $blocked = User::factory()->create([
        'role' => 'hardware_technician',
        'permissions' => ['view_quick_orders' => false, 'create_quick_orders' => false],
    ]);
    Sanctum::actingAs($blocked);

    $this->getJson('/api/v1/quick-orders')->assertForbidden();
    $this->postJson('/api/v1/quick-orders', [
        'description' => 'USB cable work',
        'task_type' => 'USB',
        'payment_method' => 'Cash',
        'completed_by_id' => $blocked->id,
        'amount' => 100,
    ])->assertForbidden();
});
