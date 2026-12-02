<?php

use App\Models\Device;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function permissionPayload(User $user, array $overrides = []): array
{
    return ['permissions' => array_merge($user->effectivePermissions(), $overrides)];
}

test('role defaults are unchanged with no overrides stored', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $reception = User::factory()->create(['role' => 'reception']);

    expect($admin->permissions)->toBeNull()
        ->and($admin->hasPermission('delete_orders'))->toBeTrue()
        ->and($admin->hasPermission('manage_permissions'))->toBeTrue()
        ->and($tech->hasPermission('delete_orders'))->toBeFalse()
        ->and($tech->hasPermission('export_orders'))->toBeFalse()
        ->and($tech->hasPermission('complete_orders'))->toBeTrue()
        ->and($reception->hasPermission('assign_orders'))->toBeTrue()
        ->and($reception->hasPermission('complete_orders'))->toBeFalse()
        ->and($reception->hasPermission('view_all_orders'))->toBeTrue();
});

test('admin can grant export to one technician only, and that technician can export', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $otherTech = User::factory()->create(['role' => 'hardware_technician']);
    Device::factory()->create(['assigned_to' => $tech->id]);

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertRedirect();
    expect($tech->fresh()->hasPermission('export_orders'))->toBeTrue()
        ->and($otherTech->fresh()->hasPermission('export_orders'))->toBeFalse();

    $this->actingAs($tech->fresh())->get('/devices/export')->assertOk();
    $this->actingAs($otherTech)->get('/devices/export')->assertForbidden();
});

test('admin can take delete away from one admin, who gets 403 on web and api, while another admin can still delete', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $limitedAdmin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create();

    $this->actingAs($admin)->put("/admin/users/{$limitedAdmin->id}/permissions", permissionPayload($limitedAdmin, ['delete_orders' => false]))->assertRedirect();
    expect($limitedAdmin->fresh()->hasPermission('delete_orders'))->toBeFalse();

    $this->actingAs($limitedAdmin->fresh())->delete("/devices/delete/{$device->id}")->assertForbidden();
    expect(Device::find($device->id))->not->toBeNull();

    Sanctum::actingAs($limitedAdmin->fresh());
    $this->deleteJson("/api/v1/devices/{$device->id}")->assertForbidden();
    expect(Device::find($device->id))->not->toBeNull();

    $this->actingAs($admin)->delete("/devices/delete/{$device->id}")->assertRedirect('/devices/index');
    expect(Device::find($device->id))->toBeNull();
});

test('reception granted complete can complete an order, without it they get 403', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $reception = User::factory()->create(['role' => 'reception']);
    $device = Device::factory()->create(['repair_status' => 'pending']);

    $this->actingAs($reception)->post("/devices/{$device->id}/complete")->assertForbidden();
    expect($device->fresh()->repair_status)->toBe('pending');

    $this->actingAs($admin)->put("/admin/users/{$reception->id}/permissions", permissionPayload($reception, ['complete_orders' => true]))->assertRedirect();

    $this->actingAs($reception->fresh())->post("/devices/{$device->id}/complete")->assertRedirect();
    expect($device->fresh()->repair_status)->toBe('completed');
});

test('a user without manage permissions cannot open the toggles route, and the toggles are not on the page for them', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $manager = User::factory()->create(['role' => 'hardware_technician', 'permissions' => ['manage_users' => true]]);

    // The route itself is gated, not just hidden in the UI.
    $this->actingAs($tech)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertForbidden();
    $this->actingAs($manager)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertForbidden();

    // A user with manage_users but not manage_permissions can open
    // Manage Users, but sees no toggle forms.
    $this->actingAs($manager)->get('/admin/users')->assertOk()
        ->assertDontSee('Save permissions for');
    $this->actingAs($admin)->get('/admin/users')->assertOk()
        ->assertSee('Save permissions for');
});

test('admin cannot remove their own manage users or manage permissions toggle', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->put("/admin/users/{$admin->id}/permissions", permissionPayload($admin, ['manage_permissions' => false]))->assertRedirect();
    expect($admin->fresh()->hasPermission('manage_permissions'))->toBeTrue();

    $this->actingAs($admin)->put("/admin/users/{$admin->id}/permissions", permissionPayload($admin, ['manage_users' => false]))->assertRedirect();
    expect($admin->fresh()->hasPermission('manage_users'))->toBeTrue();

    // The other admin still holds both, so the last-holder guard
    // is not what saved the first admin here, the self guard is.
    expect($otherAdmin->fresh()->hasPermission('manage_permissions'))->toBeTrue();
});

test('admin cannot remove the last holder of manage permissions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $otherAdmin = User::factory()->create(['role' => 'admin']);

    // Removing it from the other admin is fine while this admin holds it.
    $this->actingAs($admin)->put("/admin/users/{$otherAdmin->id}/permissions", permissionPayload($otherAdmin, ['manage_permissions' => false]))->assertRedirect();
    expect($otherAdmin->fresh()->hasPermission('manage_permissions'))->toBeFalse();

    // Now this admin is the last holder, so removing it from
    // themselves is blocked by both the self guard and the last-holder guard.
    $this->actingAs($admin)->put("/admin/users/{$admin->id}/permissions", permissionPayload($admin, ['manage_permissions' => false]))->assertRedirect();
    expect($admin->fresh()->hasPermission('manage_permissions'))->toBeTrue();
});

test('changing a role resets permission overrides to the new role defaults', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertRedirect();
    expect($tech->fresh()->hasPermission('export_orders'))->toBeTrue();

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/role", ['role' => 'reception'])->assertRedirect();
    expect($tech->fresh()->role)->toBe('reception')
        ->and($tech->fresh()->permissions)->toBeNull()
        ->and($tech->fresh()->hasPermission('export_orders'))->toBeFalse()
        ->and($tech->fresh()->hasPermission('assign_orders'))->toBeTrue();
});

test('technician granted view all orders sees every order through the api', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $other = User::factory()->create(['role' => 'software_technician']);
    Device::factory()->create(['assigned_to' => $tech->id]);
    Device::factory()->create(['assigned_to' => $other->id]);
    Device::factory()->create(['assigned_to' => null]);

    Sanctum::actingAs($tech);
    $this->getJson('/api/v1/devices')->assertOk()->assertJsonCount(1, 'data');

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['view_all_orders' => true]))->assertRedirect();

    Sanctum::actingAs($tech->fresh());
    $this->getJson('/api/v1/devices')->assertOk()->assertJsonCount(3, 'data');
});

test('admin can reset a user permissions to the role defaults', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertRedirect();
    expect($tech->fresh()->hasPermission('export_orders'))->toBeTrue()
        ->and($tech->fresh()->permissions)->not->toBeNull();

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions/reset")->assertRedirect();
    expect($tech->fresh()->permissions)->toBeNull()
        ->and($tech->fresh()->hasPermission('export_orders'))->toBeFalse();
});

test('saving toggles the way a browser submits them turns the permission on for the user', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $reception = User::factory()->create(['role' => 'reception']);

    expect($reception->hasPermission('export_orders'))->toBeFalse();

    // The pairs exactly as the browser serializes the fixed form, in
    // document order: hidden 0 first, then the checkbox 1 when the
    // toggle is on. Sent on the query string so PHP parses the pairs
    // in that order, the same way it parses a form body.
    $query = collect(User::PERMISSIONS)->map(function (string $permission) use ($reception) {
        $on = $permission === 'export_orders' ? true : ($reception->effectivePermissions()[$permission] ?? false);
        $pair = 'permissions[' . $permission . ']=0';
        if ($on) {
            $pair .= '&permissions[' . $permission . ']=1';
        }

        return $pair;
    })->implode('&');

    $this->actingAs($admin)->call('PUT', "/admin/users/{$reception->id}/permissions?{$query}")->assertRedirect();

    expect($reception->fresh()->hasPermission('export_orders'))->toBeTrue();

    // And the user can actually use it when logged in.
    $this->actingAs($reception->fresh())->get('/devices/export')->assertOk();
});

test('the old field order would leave the permission off', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $reception = User::factory()->create(['role' => 'reception']);

    // Old markup order: checkbox 1 first, hidden 0 after.
    $query = collect(User::PERMISSIONS)->map(function (string $permission) use ($reception) {
        $on = $permission === 'export_orders' ? true : ($reception->effectivePermissions()[$permission] ?? false);
        $pair = '';
        if ($on) {
            $pair .= 'permissions[' . $permission . ']=1&';
        }
        $pair .= 'permissions[' . $permission . ']=0';

        return $pair;
    })->implode('&');

    $this->actingAs($admin)->call('PUT', "/admin/users/{$reception->id}/permissions?{$query}")->assertRedirect();

    expect($reception->fresh()->hasPermission('export_orders'))->toBeFalse();
});

test('permission toggle hidden input comes before the checkbox so turning it on saves as on', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'hardware_technician']);

    $content = $this->actingAs($admin)->get('/admin/users')->assertOk()->getContent();

    $hidden = strpos($content, '<input type="hidden" name="permissions[export_orders]" value="0">');
    $checkbox = strpos($content, '<input type="checkbox" class="perm-toggle" name="permissions[export_orders]" value="1"');

    expect($hidden)->not->toBeFalse()
        ->and($checkbox)->not->toBeFalse()
        ->and($hidden)->toBeLessThan($checkbox);
});

test('role form warns before saving when the user has custom permissions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertRedirect();

    $this->actingAs($admin)->get('/admin/users')->assertOk()
        ->assertSee('reset the custom permissions for this user to the new role defaults')
        ->assertSee('inline-flex h-8 shrink-0 items-center gap-1.5');
});

test('role form needs no confirmation when the user is on role defaults', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    User::factory()->create(['role' => 'hardware_technician']);

    $this->actingAs($admin)->get('/admin/users')->assertOk()
        ->assertDontSee('reset the custom permissions for this user to the new role defaults')
        ->assertSee('Save role');
});

test('manage users page shows custom and role default badges, groups and the mobile user card', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician', 'name' => 'Miki']);

    $this->actingAs($admin)->put("/admin/users/{$tech->id}/permissions", permissionPayload($tech, ['export_orders' => true]))->assertRedirect();

    $this->actingAs($admin)->get('/admin/users')->assertOk()
        ->assertSee('Custom')
        ->assertSee('Role default')
        ->assertSee('disclosure')
        ->assertSee('Orders')
        ->assertSee('Quick orders')
        ->assertSee('Users')
        ->assertSee('Can export the orders list as CSV.')
        ->assertSee('Can delete quick orders.')
        ->assertSee('Can see every order, not only orders assigned to them.')
        ->assertSee('Reset to role defaults')
        ->assertSee('Save role')
        ->assertSee('Add user');
});
