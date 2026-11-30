<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

function apiPermissionPayload(User $user, array $overrides = []): array
{
    return ['permissions' => array_merge($user->effectivePermissions(), $overrides)];
}

test('login and current user return the effective permissions map', function () {
    $tech = User::factory()->create(['role' => 'hardware_technician', 'username' => 'miki']);

    $this->postJson('/api/v1/login', ['login' => 'miki', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('user.role', 'hardware_technician')
        ->assertJsonPath('user.permissions.delete_orders', false)
        ->assertJsonPath('user.permissions.complete_orders', true)
        ->assertJsonPath('user.has_custom_permissions', false);

    Sanctum::actingAs($tech);
    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('permissions.export_orders', false)
        ->assertJsonPath('has_custom_permissions', false);
});

test('admin can list users through the api with their permissions, technician cannot', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician', 'permissions' => ['export_orders' => true]]);

    Sanctum::actingAs($tech);
    $this->getJson('/api/v1/users')->assertForbidden();

    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/users')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonFragment(['has_custom_permissions' => true])
        ->assertJsonFragment(['username' => $tech->username]);
});

test('admin can grant a permission through the api, a user without manage permissions gets 403', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);
    $manager = User::factory()->create(['role' => 'hardware_technician', 'permissions' => ['manage_users' => true]]);

    Sanctum::actingAs($manager);
    $this->putJson("/api/v1/users/{$tech->id}/permissions", apiPermissionPayload($tech, ['export_orders' => true]))->assertForbidden();

    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/users/{$tech->id}/permissions", apiPermissionPayload($tech, ['export_orders' => true]))
        ->assertOk()
        ->assertJsonPath('data.permissions.export_orders', true)
        ->assertJsonPath('data.has_custom_permissions', true);
    expect($tech->fresh()->hasPermission('export_orders'))->toBeTrue();
});

test('api blocks removing your own manage permissions with 422', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/users/{$admin->id}/permissions", apiPermissionPayload($admin, ['manage_permissions' => false]))
        ->assertUnprocessable()
        ->assertJsonPath('errors.permissions.0', 'You cannot remove your own manage users or manage permissions permission.');
    expect($admin->fresh()->hasPermission('manage_permissions'))->toBeTrue();
});

test('api can reset permissions to the role defaults and change a role, which also resets them', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $tech = User::factory()->create(['role' => 'hardware_technician']);

    Sanctum::actingAs($admin);
    $this->putJson("/api/v1/users/{$tech->id}/permissions", apiPermissionPayload($tech, ['export_orders' => true]))->assertOk();
    expect($tech->fresh()->hasPermission('export_orders'))->toBeTrue();

    $this->putJson("/api/v1/users/{$tech->id}/permissions/reset")
        ->assertOk()
        ->assertJsonPath('data.permissions.export_orders', false)
        ->assertJsonPath('data.has_custom_permissions', false);
    expect($tech->fresh()->permissions)->toBeNull();

    $this->putJson("/api/v1/users/{$tech->id}/permissions", apiPermissionPayload($tech->fresh(), ['export_orders' => true]))->assertOk();
    $this->putJson("/api/v1/users/{$tech->id}/role", ['role' => 'reception'])
        ->assertOk()
        ->assertJsonPath('data.role', 'reception')
        ->assertJsonPath('data.permissions.export_orders', false)
        ->assertJsonPath('data.has_custom_permissions', false);
});
