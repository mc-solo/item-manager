<?php

use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

function inventoryApiUser(string $role, array $permissions = []): User
{
    return User::factory()->create(['role' => $role, 'permissions' => $permissions]);
}

test('api inventory requires authentication', function () {
    $this->getJson('/api/v1/inventory')->assertUnauthorized();
    $this->postJson('/api/v1/inventory', [])->assertUnauthorized();
    $this->getJson('/api/v1/inventory/1')->assertUnauthorized();
});

test('api lists in shop oldest first with pagination meta and item shape', function () {
    $reception = inventoryApiUser(User::ROLE_RECEPTION);
    $older = InventoryItem::factory()->create([
        'item_name' => 'Older phone',
        'owner_name' => 'Owner Alpha',
        'received_at' => now()->subDays(10),
        'received_by' => $reception->id,
        'accessories' => ['charger', 'sim'],
    ]);
    InventoryItem::factory()->create([
        'item_name' => 'Newer phone',
        'received_at' => now()->subDay(),
        'received_by' => $reception->id,
    ]);
    InventoryItem::factory()->returned()->create([
        'item_name' => 'Returned phone',
        'received_by' => $reception->id,
    ]);

    Sanctum::actingAs($reception);
    $this->getJson('/api/v1/inventory')
        ->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.current_page', 1)
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('data.0.id', $older->id)
        ->assertJsonPath('data.0.code', $older->code)
        ->assertJsonPath('data.0.item_name', 'Older phone')
        ->assertJsonPath('data.0.owner_name', 'Owner Alpha')
        ->assertJsonPath('data.0.status', InventoryItem::STATUS_IN_SHOP)
        ->assertJsonPath('data.0.accessories', ['charger', 'sim'])
        ->assertJsonPath('data.0.accessory_labels', ['Charger', 'SIM'])
        ->assertJsonPath('data.0.received_by.id', $reception->id)
        ->assertJsonPath('data.0.received_by.name', $reception->name)
        ->assertJsonPath('data.0.returned_by', null)
        ->assertJsonPath('data.0.days_in_shop', 10)
        ->assertJsonPath('data.0.is_overdue', true)
        ->assertJsonPath('data.1.item_name', 'Newer phone');
});

test('api inventory status, search and over 7 days filters work', function () {
    $admin = inventoryApiUser(User::ROLE_ADMIN);
    InventoryItem::factory()->create([
        'item_name' => 'HP Pavilion laptop',
        'owner_name' => 'Owner Alpha',
        'owner_phone' => '0911222333',
        'received_at' => now()->subDays(9),
        'received_by' => $admin->id,
    ]);
    InventoryItem::factory()->create([
        'item_name' => 'Tecno Spark',
        'owner_name' => 'Owner Beta',
        'owner_phone' => '0944555666',
        'received_at' => now(),
        'received_by' => $admin->id,
    ]);
    InventoryItem::factory()->returned()->create([
        'item_name' => 'Returned phone',
        'received_at' => now()->subDays(20),
        'received_by' => $admin->id,
    ]);

    Sanctum::actingAs($admin);

    $this->getJson('/api/v1/inventory?status=returned')
        ->assertOk()->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.item_name', 'Returned phone');

    $this->getJson('/api/v1/inventory?status=all')
        ->assertOk()->assertJsonPath('meta.total', 3);

    foreach (['INV-0001', 'Pavilion', 'Alpha', '0911222'] as $term) {
        $this->getJson('/api/v1/inventory?search='.$term)
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.item_name', 'HP Pavilion laptop');
    }

    $this->getJson('/api/v1/inventory?over_7_days=true')
        ->assertOk()->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.item_name', 'HP Pavilion laptop');

    $this->getJson('/api/v1/inventory?status=nope')->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

test('api creates an item with photo, INV code and order link', function () {
    Storage::fake('public');
    $reception = inventoryApiUser(User::ROLE_RECEPTION);
    $device = Device::factory()->create(['order_number' => 'TPB-00042']);

    Sanctum::actingAs($reception);
    $response = $this->post('/api/v1/inventory', [
        'item_name' => 'Samsung Galaxy A14, black',
        'owner_name' => 'Customer One',
        'owner_phone' => '0911000000',
        'photo' => UploadedFile::fake()->image('photo.webp', 800, 600),
        'received_at' => now()->subHours(2)->toISOString(),
        'notes' => 'Cracked screen corner noted at intake.',
        'storage_location' => 'Shelf 2',
        'accessories' => ['charger', 'sim'],
        'device_order_number' => 'TPB-00042',
    ], ['Accept' => 'application/json']);

    $response->assertCreated()
        ->assertJsonPath('data.code', 'INV-0001')
        ->assertJsonPath('data.status', InventoryItem::STATUS_IN_SHOP)
        ->assertJsonPath('data.received_by.id', $reception->id)
        ->assertJsonPath('data.device_id', $device->id)
        ->assertJsonPath('data.device_order_number', 'TPB-00042');

    $item = InventoryItem::sole();
    expect($item->photo_path)->toStartWith('inventory/');
    Storage::disk('public')->assertExists($item->photo_path);
    expect($response->json('data.photo_url'))->toContain($item->photo_path);
});

test('api validates create fields like the web', function () {
    Storage::fake('public');
    $reception = inventoryApiUser(User::ROLE_RECEPTION);

    Sanctum::actingAs($reception);
    $this->postJson('/api/v1/inventory', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['item_name', 'owner_name']);

    $this->post('/api/v1/inventory', [
        'item_name' => 'Phone',
        'owner_name' => 'Owner One',
        'photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        'accessories' => ['not-a-thing'],
        'device_order_number' => 'TPB-99999',
    ], ['Accept' => 'application/json'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['photo', 'accessories.0', 'device_order_number']);

    expect(InventoryItem::count())->toBe(0);
});

test('api shows and updates an item, photo replace deletes the old file', function () {
    Storage::fake('public');
    $reception = inventoryApiUser(User::ROLE_RECEPTION);
    Storage::disk('public')->put('inventory/old.webp', 'fake');
    $item = InventoryItem::factory()->create([
        'received_by' => $reception->id,
        'photo_path' => 'inventory/old.webp',
        'notes' => 'Before',
    ]);

    Sanctum::actingAs($reception);
    $this->getJson("/api/v1/inventory/{$item->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $item->id)
        ->assertJsonPath('data.notes', 'Before');

    // PATCH is partial: untouched fields keep their values.
    $this->patchJson("/api/v1/inventory/{$item->id}", ['notes' => 'After'])
        ->assertOk()
        ->assertJsonPath('data.notes', 'After')
        ->assertJsonPath('data.item_name', $item->item_name);

    $this->post("/api/v1/inventory/{$item->id}", [
        '_method' => 'PUT',
        'item_name' => $item->item_name,
        'owner_name' => $item->owner_name,
        'photo' => UploadedFile::fake()->image('new.jpg', 800, 600),
    ], ['Accept' => 'application/json'])->assertOk();

    Storage::disk('public')->assertMissing('inventory/old.webp');
    Storage::disk('public')->assertExists($item->fresh()->photo_path);
});

test('api mark returned records who and when, reopen clears it', function () {
    $reception = inventoryApiUser(User::ROLE_RECEPTION);
    $item = InventoryItem::factory()->create(['received_by' => $reception->id]);

    Sanctum::actingAs($reception);
    $this->postJson("/api/v1/inventory/{$item->id}/return")
        ->assertOk()
        ->assertJsonPath('data.status', InventoryItem::STATUS_RETURNED)
        ->assertJsonPath('data.returned_by.id', $reception->id);
    expect($item->fresh()->returned_at)->not->toBeNull();

    $this->postJson("/api/v1/inventory/{$item->id}/reopen")
        ->assertOk()
        ->assertJsonPath('data.status', InventoryItem::STATUS_IN_SHOP)
        ->assertJsonPath('data.returned_at', null)
        ->assertJsonPath('data.returned_by', null);
});

test('api technicians can view but cannot manage inventory', function () {
    $tech = inventoryApiUser(User::ROLE_HARDWARE_TECHNICIAN);
    $item = InventoryItem::factory()->create(['received_by' => $tech->id]);

    Sanctum::actingAs($tech);
    $this->getJson('/api/v1/inventory')->assertOk();
    $this->getJson("/api/v1/inventory/{$item->id}")->assertOk();
    $this->postJson('/api/v1/inventory', [
        'item_name' => 'Phone', 'owner_name' => 'Owner',
    ])->assertForbidden();
    $this->putJson("/api/v1/inventory/{$item->id}", [
        'item_name' => 'Phone', 'owner_name' => 'Owner',
    ])->assertForbidden();
    $this->postJson("/api/v1/inventory/{$item->id}/return")->assertForbidden();
    $this->postJson("/api/v1/inventory/{$item->id}/reopen")->assertForbidden();
    $this->deleteJson("/api/v1/inventory/{$item->id}")->assertForbidden();
    expect($item->fresh()->status)->toBe(InventoryItem::STATUS_IN_SHOP);
});

test('api blocks reads without the view toggle', function () {
    $blocked = inventoryApiUser(User::ROLE_RECEPTION, [
        'view_inventory' => false,
        'manage_inventory' => false,
    ]);
    $item = InventoryItem::factory()->create(['received_by' => $blocked->id]);

    Sanctum::actingAs($blocked);
    $this->getJson('/api/v1/inventory')->assertForbidden();
    $this->getJson("/api/v1/inventory/{$item->id}")->assertForbidden();
    $this->postJson('/api/v1/inventory', [
        'item_name' => 'Phone', 'owner_name' => 'Owner',
    ])->assertForbidden();
});

test('api only admin can delete, and the photo file goes with it', function () {
    Storage::fake('public');
    $reception = inventoryApiUser(User::ROLE_RECEPTION);
    $admin = inventoryApiUser(User::ROLE_ADMIN);
    Storage::disk('public')->put('inventory/photo.webp', 'fake');
    $item = InventoryItem::factory()->create([
        'received_by' => $reception->id,
        'photo_path' => 'inventory/photo.webp',
    ]);

    Sanctum::actingAs($reception);
    $this->deleteJson("/api/v1/inventory/{$item->id}")->assertForbidden();
    expect(InventoryItem::count())->toBe(1);

    Sanctum::actingAs($admin);
    $this->deleteJson("/api/v1/inventory/{$item->id}")
        ->assertOk()
        ->assertJsonPath('message', 'Inventory item deleted.');
    expect(InventoryItem::count())->toBe(0);
    Storage::disk('public')->assertMissing('inventory/photo.webp');
});

test('api dashboard gains inventory counts and keeps existing keys', function () {
    $admin = inventoryApiUser(User::ROLE_ADMIN);
    InventoryItem::factory()->create(['received_by' => $admin->id, 'received_at' => now()]);
    InventoryItem::factory()->create(['received_by' => $admin->id, 'received_at' => now()->subDays(10)]);
    InventoryItem::factory()->returned()->create(['received_by' => $admin->id, 'received_at' => now()->subDays(20)]);

    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonPath('inventory.in_shop_now', 2)
        ->assertJsonPath('inventory.received_today', 1)
        ->assertJsonPath('inventory.over_7_days', 1)
        ->assertJsonStructure(['totalDevices', 'pendingCount', 'recentDevices', 'inventory']);
});

test('api dashboard hides inventory counts without the view toggle', function () {
    $blocked = inventoryApiUser(User::ROLE_RECEPTION, ['view_inventory' => false]);

    Sanctum::actingAs($blocked);
    $this->getJson('/api/v1/dashboard')
        ->assertOk()
        ->assertJsonMissingPath('inventory');
});
