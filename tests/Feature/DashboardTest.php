<?php

use App\Models\Device;
use App\Models\QuickOrder;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/dashboard')->assertStatus(200)
        ->assertSee('Go to Orders')
        ->assertDontSee('Go to Devices');
});

test('dashboard shows quick orders money and who took it', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Miki']);
    $tech = User::factory()->create(['role' => 'hardware_technician', 'name' => 'Mesi']);

    QuickOrder::create(['description' => 'Copied music to USB', 'amount' => 200, 'user_id' => $tech->id]);
    QuickOrder::create(['description' => 'Flashed a phone', 'amount' => 500, 'user_id' => $admin->id]);

    // Admin sees everyone's quick orders, with the name of who took each one,
    // and the quick money is in the income card too. The totals include quick orders.
    $this->actingAs($admin)->get('/dashboard')->assertOk()
        ->assertSee('Quick orders today')
        ->assertSee('700')
        ->assertSee('USB')
        ->assertSee('2 orders in total')
        ->assertSee('from quick orders this month')
        ->assertSee('Copied music to USB')
        ->assertSee('Mesi')
        ->assertSee('Flashed a phone')
        ->assertSee('Miki');

    // A technician only sees their own quick orders.
    $this->actingAs($tech)->get('/dashboard')->assertOk()
        ->assertSee('Quick orders today')
        ->assertSee('200')
        ->assertSee('1 orders in total')
        ->assertSee('Copied music to USB')
        ->assertDontSee('Flashed a phone')
        ->assertDontSee('Miki');
});
test('completed income row counts today quick orders, not yesterday repairs', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    Device::factory()->create([
        'repair_status' => 'completed',
        'amount' => 1234,
        'created_at' => now()->subDay(),
        'updated_at' => now()->subDay(),
    ]);
    QuickOrder::create(['description' => 'USB cable work', 'task_type' => 'USB', 'amount' => 600, 'user_id' => $admin->id]);

    $content = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

    preg_match('/Completed income<\/dt>\s*<dd[^>]*>([\d,]+) ETB<\/dd>/', $content, $matches);

    expect($matches[1] ?? null)->toBe('600');
});
