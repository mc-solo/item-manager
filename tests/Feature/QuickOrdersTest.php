<?php

use App\Models\QuickOrder;
use App\Models\User;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/quick-orders')->assertRedirect('/login');
});

test('every role can open the quick orders tab', function () {
    foreach (['admin', 'hardware_technician', 'software_technician', 'reception'] as $role) {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get('/quick-orders')->assertOk()
            ->assertSee('Quick orders')
            ->assertSee('What was done');
    }
});

test('a quick order can be registered and shows in the list with today total', function () {
    $user = User::factory()->create(['role' => 'reception']);

    $this->actingAs($user)->post('/quick-orders', [
        'description' => 'Copied music to USB',
        'amount' => '200',
    ])->assertRedirect(route('quick-orders.index'));

    $this->assertDatabaseHas('quick_orders', [
        'description' => 'Copied music to USB',
        'amount' => 200,
        'user_id' => $user->id,
    ]);

    $this->actingAs($user)->get('/quick-orders')->assertOk()
        ->assertSee('Copied music to USB')
        ->assertSee('200');
});

test('quick order registration validates description and amount', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)->post('/quick-orders', [
        'description' => '',
        'amount' => '-5',
    ])->assertSessionHasErrors(['description', 'amount']);

    $this->assertDatabaseCount('quick_orders', 0);
});

test('the sidebar shows Quick orders to a technician', function () {
    $user = User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee('Quick orders');
});
