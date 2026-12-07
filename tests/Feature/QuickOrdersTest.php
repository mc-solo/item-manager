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

        $response = $this->actingAs($user)->get('/quick-orders')->assertOk()
            ->assertSee('Quick orders')
            ->assertSee('What was done')
            ->assertSee('Task type')
            ->assertSee('USB cable work')
            ->assertDontSee('File transfer')
            ->assertSee('Completed by')
            ->assertSee('Paid with')
            ->assertSee('Telebirr')
            ->assertSee('Custom amount');

        // Only technicians appear in the Completed by list, so only
        // they see themselves as "Me" in it.
        if (in_array($role, User::TECHNICIAN_ROLES, true)) {
            $response->assertSee('Me ('.$user->name.')');
        } else {
            $response->assertDontSee('Me ('.$user->name.')');
        }
    }
});

test('the completed by list only shows technicians', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $reception = User::factory()->create(['role' => 'reception']);
    $hardware = User::factory()->create(['role' => 'hardware_technician']);
    $software = User::factory()->create(['role' => 'software_technician']);

    $this->actingAs($admin)->get('/quick-orders')->assertOk()
        ->assertSee('value="'.$hardware->id.'"', false)
        ->assertSee('value="'.$software->id.'"', false)
        ->assertDontSee('value="'.$admin->id.'"', false)
        ->assertDontSee('value="'.$reception->id.'"', false);
});

test('an admin or reception user cannot be set as completed by', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $reception = User::factory()->create(['role' => 'reception']);

    foreach ([$admin, $reception] as $person) {
        $this->actingAs($admin)->post('/quick-orders', [
            'description' => 'Copied music to USB',
            'task_type' => 'USB',
            'payment_method' => 'Cash',
            'completed_by_id' => $person->id,
            'amount' => '200',
        ])->assertSessionHasErrors('completed_by_id');

        $this->assertDatabaseMissing('quick_orders', ['completed_by_id' => $person->id]);
    }
});

test('a user without the view quick orders toggle cannot open the tab', function () {
    $user = User::factory()->create([
        'role' => 'hardware_technician',
        'permissions' => ['view_quick_orders' => false],
    ]);

    $this->actingAs($user)->get('/quick-orders')->assertForbidden();
    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertDontSee('Quick orders today');
});

test('a quick order can be registered and shows in the list with today total', function () {
    $user = User::factory()->create(['role' => 'reception']);
    $tech = User::factory()->create(['role' => 'hardware_technician', 'name' => 'Miki']);

    $this->actingAs($user)->post('/quick-orders', [
        'description' => 'Copied music to USB',
        'task_type' => 'USB',
        'payment_method' => 'Telebirr',
        'completed_by_id' => $tech->id,
        'amount' => '200',
    ])->assertRedirect(route('quick-orders.index'));

    $this->assertDatabaseHas('quick_orders', [
        'description' => 'Copied music to USB',
        'task_type' => 'USB',
        'payment_method' => 'Telebirr',
        'amount' => 200,
        'user_id' => $user->id,
        'completed_by_id' => $tech->id,
    ]);

    $this->actingAs($user)->get('/quick-orders')->assertOk()
        ->assertSee('Copied music to USB')
        ->assertSee('USB')
        ->assertSee('Telebirr')
        ->assertSee('Miki')
        ->assertSee('200');
});

test('quick order registration validates description, task type, payment method, completed by and amount', function () {
    $user = User::factory()->create(['role' => 'admin']);

    $this->actingAs($user)->post('/quick-orders', [
        'description' => '',
        'task_type' => 'Not a real type',
        'payment_method' => 'Card',
        'completed_by_id' => 99999,
        'amount' => '-5',
    ])->assertSessionHasErrors(['description', 'task_type', 'payment_method', 'completed_by_id', 'amount']);

    $this->assertDatabaseCount('quick_orders', 0);
});

test('only an admin can delete a quick order', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $quickOrder = QuickOrder::create([
        'description' => 'USB cable work',
        'task_type' => 'USB',
        'payment_method' => 'Cash',
        'amount' => 200,
        'user_id' => $tech->id,
        'completed_by_id' => $tech->id,
    ]);

    $this->actingAs($tech)->delete("/quick-orders/{$quickOrder->id}")->assertForbidden();
    $this->assertDatabaseHas('quick_orders', ['id' => $quickOrder->id]);

    $this->actingAs($tech)->get('/quick-orders')->assertOk()
        ->assertDontSee('Delete');

    $this->actingAs($admin)->get('/quick-orders')->assertOk()
        ->assertSee('Delete quick order?')
        ->assertSee('Delete quick order', false)
        ->assertDontSee('confirm(');

    $this->actingAs($admin)->delete("/quick-orders/{$quickOrder->id}")
        ->assertRedirect(route('quick-orders.index'));
    $this->assertDatabaseMissing('quick_orders', ['id' => $quickOrder->id]);
});

test('the sidebar shows Quick orders to a technician', function () {
    $user = User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($user)->get('/dashboard')->assertOk()
        ->assertSee('Quick orders');
});
