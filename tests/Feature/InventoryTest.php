<?php

use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

function inventoryUser(string $role): User
{
    return User::factory()->create(['role' => $role]);
}

test('guests are redirected to the login page', function () {
    $this->get('/inventory')->assertRedirect('/login');
});

test('reception can receive an item and it gets an INV code', function () {
    $reception = inventoryUser(User::ROLE_RECEPTION);

    $this->actingAs($reception)->post('/inventory', [
        'item_name' => 'Samsung Galaxy A14, black',
        'owner_name' => 'Customer One',
        'owner_phone' => '0911000000',
        'received_at' => now()->format('Y-m-d\TH:i'),
        'notes' => 'Cracked screen corner noted at intake.',
        'storage_location' => 'Shelf 2',
        'accessories' => ['charger', 'sim'],
    ])->assertRedirect(route('inventory.index'));

    $item = InventoryItem::sole();
    expect($item->code)->toBe('INV-0001')
        ->and($item->status)->toBe(InventoryItem::STATUS_IN_SHOP)
        ->and($item->received_by)->toBe($reception->id)
        ->and($item->accessories)->toBe(['charger', 'sim']);
});

test('item name and owner are required', function () {
    $reception = inventoryUser(User::ROLE_RECEPTION);

    $this->actingAs($reception)->post('/inventory', [])
        ->assertSessionHasErrors(['item_name', 'owner_name']);
    expect(InventoryItem::count())->toBe(0);
});

test('list defaults to in shop oldest first and filters work', function () {
    $admin = inventoryUser(User::ROLE_ADMIN);
    $older = InventoryItem::factory()->create(['item_name' => 'Older phone', 'received_at' => now()->subDays(3), 'received_by' => $admin->id]);
    $newer = InventoryItem::factory()->create(['item_name' => 'Newer phone', 'received_at' => now()->subDay(), 'received_by' => $admin->id]);
    $returned = InventoryItem::factory()->returned()->create(['item_name' => 'Returned phone', 'received_by' => $admin->id]);

    $this->actingAs($admin)->get('/inventory')->assertOk()
        ->assertSeeInOrder(['Older phone', 'Newer phone'])
        ->assertDontSee('Returned phone');

    $this->actingAs($admin)->get('/inventory?status=returned')->assertOk()
        ->assertSee('Returned phone')
        ->assertDontSee('Older phone');

    $this->actingAs($admin)->get('/inventory?status=all')->assertOk()
        ->assertSee('Older phone')
        ->assertSee('Returned phone');
});

test('search matches code, item, owner and phone', function () {
    $admin = inventoryUser(User::ROLE_ADMIN);
    InventoryItem::factory()->create([
        'item_name' => 'HP Pavilion laptop',
        'owner_name' => 'Owner Alpha',
        'owner_phone' => '0911222333',
        'received_by' => $admin->id,
    ]);
    InventoryItem::factory()->create([
        'item_name' => 'Tecno Spark',
        'owner_name' => 'Owner Beta',
        'owner_phone' => '0944555666',
        'received_by' => $admin->id,
    ]);

    foreach (['INV-0001', 'Pavilion', 'Alpha', '0911222'] as $term) {
        $this->actingAs($admin)->get('/inventory?q=' . $term)->assertOk()
            ->assertSee('HP Pavilion laptop')
            ->assertDontSee('Tecno Spark');
    }
});

test('mark returned records who and when, reopen clears it', function () {
    $reception = inventoryUser(User::ROLE_RECEPTION);
    $item = InventoryItem::factory()->create(['received_by' => $reception->id]);

    $this->actingAs($reception)->post("/inventory/{$item->id}/return")->assertRedirect();
    $item->refresh();
    expect($item->status)->toBe(InventoryItem::STATUS_RETURNED)
        ->and($item->returned_by)->toBe($reception->id)
        ->and($item->returned_at)->not->toBeNull();

    $this->actingAs($reception)->post("/inventory/{$item->id}/reopen")->assertRedirect();
    $item->refresh();
    expect($item->status)->toBe(InventoryItem::STATUS_IN_SHOP)
        ->and($item->returned_by)->toBeNull()
        ->and($item->returned_at)->toBeNull();
});

test('technicians can view but cannot manage inventory', function () {
    $tech = inventoryUser(User::ROLE_HARDWARE_TECHNICIAN);
    $item = InventoryItem::factory()->create(['received_by' => $tech->id]);

    $this->actingAs($tech)->get('/inventory')->assertOk()->assertSee($item->item_name);
    $this->actingAs($tech)->get('/inventory/create')->assertForbidden();
    $this->actingAs($tech)->post('/inventory', [
        'item_name' => 'Phone', 'owner_name' => 'Owner',
    ])->assertForbidden();
    $this->actingAs($tech)->get("/inventory/{$item->id}/edit")->assertForbidden();
    $this->actingAs($tech)->put("/inventory/{$item->id}", [
        'item_name' => 'Phone', 'owner_name' => 'Owner',
    ])->assertForbidden();
    $this->actingAs($tech)->post("/inventory/{$item->id}/return")->assertForbidden();
    expect($item->fresh()->status)->toBe(InventoryItem::STATUS_IN_SHOP);
});

test('only admin can delete, and the photo file goes with it', function () {
    Storage::fake('public');
    $reception = inventoryUser(User::ROLE_RECEPTION);
    $admin = inventoryUser(User::ROLE_ADMIN);
    Storage::disk('public')->put('inventory/photo.webp', 'fake');
    $item = InventoryItem::factory()->create([
        'received_by' => $reception->id,
        'photo_path' => 'inventory/photo.webp',
    ]);

    $this->actingAs($reception)->delete("/inventory/{$item->id}")->assertForbidden();
    expect(InventoryItem::count())->toBe(1);

    $this->actingAs($admin)->delete("/inventory/{$item->id}")
        ->assertRedirect(route('inventory.index'));
    expect(InventoryItem::count())->toBe(0);
    Storage::disk('public')->assertMissing('inventory/photo.webp');
});

test('photo upload is stored, replacing deletes the old file, bad files are rejected', function () {
    Storage::fake('public');
    $reception = inventoryUser(User::ROLE_RECEPTION);

    $this->actingAs($reception)->post('/inventory', [
        'item_name' => 'iPhone 12',
        'owner_name' => 'Owner One',
        'photo' => UploadedFile::fake()->image('photo.webp', 800, 600),
    ])->assertRedirect(route('inventory.index'));

    $item = InventoryItem::sole();
    expect($item->photo_path)->toStartWith('inventory/');
    Storage::disk('public')->assertExists($item->photo_path);
    $oldPath = $item->photo_path;

    $this->actingAs($reception)->put("/inventory/{$item->id}", [
        'item_name' => 'iPhone 12',
        'owner_name' => 'Owner One',
        'photo' => UploadedFile::fake()->image('photo2.jpg', 800, 600),
    ])->assertRedirect();
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($item->fresh()->photo_path);

    $this->actingAs($reception)->post('/inventory', [
        'item_name' => 'Phone',
        'owner_name' => 'Owner Two',
        'photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
    ])->assertSessionHasErrors('photo');
});

test('an item can link to a repair order by order number', function () {
    $reception = inventoryUser(User::ROLE_RECEPTION);
    $device = Device::factory()->create(['order_number' => 'TPB-00042']);

    $this->actingAs($reception)->post('/inventory', [
        'item_name' => 'Galaxy A14',
        'owner_name' => 'Owner One',
        'device_order_number' => 'TPB-00042',
    ])->assertRedirect(route('inventory.index'));
    expect(InventoryItem::sole()->device_id)->toBe($device->id);

    $this->actingAs($reception)->get('/inventory')->assertOk()->assertSee('TPB-00042');

    $this->actingAs($reception)->post('/inventory', [
        'item_name' => 'Phone',
        'owner_name' => 'Owner Two',
        'device_order_number' => 'TPB-99999',
    ])->assertSessionHasErrors('device_order_number');
});

test('dashboard shows inventory counts with the over 7 days flag', function () {
    $admin = inventoryUser(User::ROLE_ADMIN);
    InventoryItem::factory()->create(['received_by' => $admin->id, 'received_at' => now()]);
    InventoryItem::factory()->create(['received_by' => $admin->id, 'received_at' => now()->subDays(10)]);
    InventoryItem::factory()->returned()->create(['received_by' => $admin->id, 'received_at' => now()->subDays(20)]);

    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Inventory')
        ->assertSee('In shop now')
        ->assertSee('Received today')
        ->assertSee('Over 7 days')
        ->assertViewHas('inventoryInShopCount', 2)
        ->assertViewHas('inventoryReceivedTodayCount', 1)
        ->assertViewHas('inventoryOverdueCount', 1);
});

test('role defaults: reception manages, technicians view only', function () {
    expect(inventoryUser(User::ROLE_RECEPTION)->canManageInventory())->toBeTrue()
        ->and(inventoryUser(User::ROLE_HARDWARE_TECHNICIAN)->canViewInventory())->toBeTrue()
        ->and(inventoryUser(User::ROLE_HARDWARE_TECHNICIAN)->canManageInventory())->toBeFalse()
        ->and(inventoryUser(User::ROLE_SOFTWARE_TECHNICIAN)->canManageInventory())->toBeFalse()
        ->and(inventoryUser(User::ROLE_ADMIN)->canManageInventory())->toBeTrue();
});
