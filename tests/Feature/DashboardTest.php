<?php

use App\Models\Device;
use App\Models\QuickOrder;
use App\Models\Transaction;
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
test('weekly report shows who completed what money this week, admin only', function () {
    $admin = User::factory()->create(['role' => 'admin', 'name' => 'Miki']);
    $mesi = User::factory()->create(['role' => 'hardware_technician', 'name' => 'Mesi']);
    $samson = User::factory()->create(['role' => 'software_technician', 'name' => 'Samson']);

    Device::factory()->create(['repair_status' => 'completed', 'amount' => 1000, 'assigned_to' => $mesi->id, 'updated_at' => now()]);
    Device::factory()->create(['repair_status' => 'completed', 'amount' => 500, 'assigned_to' => $mesi->id, 'updated_at' => now()]);
    Device::factory()->create(['repair_status' => 'completed', 'amount' => 2000, 'assigned_to' => $samson->id, 'updated_at' => now()]);
    Device::factory()->create(['repair_status' => 'completed', 'amount' => 700, 'assigned_to' => null, 'updated_at' => now()]);
    // Last week and pending work must not count in this week.
    Device::factory()->create(['repair_status' => 'completed', 'amount' => 9999, 'assigned_to' => $mesi->id, 'updated_at' => now()->subWeek()]);
    Device::factory()->create(['repair_status' => 'pending', 'amount' => 8888, 'assigned_to' => $mesi->id, 'updated_at' => now()]);

    QuickOrder::create(['description' => 'USB work', 'task_type' => 'USB', 'amount' => 300, 'user_id' => $mesi->id, 'completed_by_id' => $mesi->id]);
    QuickOrder::create(['description' => 'Flashing', 'task_type' => 'Flashing', 'amount' => 400, 'user_id' => $admin->id]);

    $content = $this->actingAs($admin)->get('/dashboard')->assertOk()->getContent();

    expect($content)->toContain('Weekly report');

    // Scope the money checks to the weekly report card itself: the
    // excluded orders still show in Recent orders, so a whole-page
    // absence check would be wrong.
    preg_match('/Weekly report<\/h2>(.*?)Quick orders today/s', $content, $matches);
    $weekly = $matches[1] ?? '';

    expect($weekly)
        ->toContain('Mesi')
        ->toContain('1,800') // Mesi: 1,500 repairs + 300 quick orders
        ->toContain('Samson')
        ->toContain('2,000')
        ->toContain('Unassigned')
        ->toContain('700')
        ->toContain('Miki')
        ->toContain('400')
        ->toContain('4,900') // week total: 1,800 + 2,000 + 700 + 400
        ->not->toContain('9,999')
        ->not->toContain('8,888');

    // A technician must not see the admin weekly report.
    $this->actingAs($mesi)->get('/dashboard')->assertOk()
        ->assertDontSee('Weekly report');
});

test('daily report splits payments by method for the chosen day', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create(['repair_status' => 'completed', 'amount' => 5000]);
    $other = Device::factory()->create(['repair_status' => 'completed', 'amount' => 5000]);

    Transaction::create(['device_id' => $device->id, 'type' => 'cash', 'amount' => 1000, 'payment_method' => 'Cash', 'created_at' => now()]);
    Transaction::create(['device_id' => $device->id, 'type' => 'deposit', 'amount' => 500, 'payment_method' => 'Telebirr', 'created_at' => now()]);
    Transaction::create(['device_id' => $other->id, 'type' => 'deposit', 'amount' => 300, 'payment_method' => null, 'created_at' => now()]);
    Transaction::create(['device_id' => $device->id, 'type' => 'cash', 'amount' => 200, 'payment_method' => 'CBE', 'created_at' => now()->subDay()]);

    QuickOrder::create(['description' => 'USB work', 'task_type' => 'USB', 'amount' => 400, 'payment_method' => 'Cash', 'user_id' => $admin->id, 'created_at' => now()]);
    $quickYesterday = QuickOrder::create(['description' => 'Flashing', 'task_type' => 'Flashing', 'amount' => 600, 'payment_method' => 'Telebirr', 'user_id' => $admin->id]);
    // created_at is not mass assignable on quick orders.
    $quickYesterday->forceFill(['created_at' => now()->subDay()])->save();

    $dailySection = function (string $content) {
        preg_match('/Daily report<\/h2>(.*?)Weekly report/s', $content, $matches);

        return $matches[1] ?? '';
    };

    // Today: Cash 1,000 + 400, Telebirr 500, CBE 0. The 300 payment
    // with no method is left out of the report.
    $today = $dailySection($this->actingAs($admin)->get('/dashboard')->assertOk()->getContent());
    expect($today)
        ->toContain('Cash')->toContain('1,400')
        ->toContain('Telebirr')->toContain('500')
        ->toContain('CBE')->toContain('0 ETB')
        ->toContain('Total paid')->toContain('1,900')
        ->not->toContain('Not recorded')
        ->not->toContain('600');

    // Yesterday: only the CBE repair payment and the Telebirr quick order.
    $yesterday = $dailySection($this->actingAs($admin)->get('/dashboard?report_date='.now()->subDay()->format('Y-m-d'))->assertOk()->getContent());
    expect($yesterday)
        ->toContain('Telebirr')->toContain('600')
        ->toContain('CBE')->toContain('200')
        ->toContain('Total paid')->toContain('800')
        ->not->toContain('1,400');

    // A bad date falls back to today instead of erroring.
    $fallback = $dailySection($this->actingAs($admin)->get('/dashboard?report_date=not-a-date')->assertOk()->getContent());
    expect($fallback)->toContain('1,900');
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
