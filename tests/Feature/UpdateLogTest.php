<?php

use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/updates')->assertRedirect('/login');
});

test('admin can see the update log', function () {
    $this->actingAs(User::factory()->create(['role' => User::ROLE_ADMIN]));

    $this->get('/updates')->assertOk()
        ->assertSee('Updates')
        ->assertSee('v1.1.0')
        ->assertSee('Location based attendance', false);
});

test('non-admin users cannot see the update log', function (string $role) {
    $this->actingAs(User::factory()->create(['role' => $role]));

    $this->get('/updates')->assertForbidden();
})->with([
    User::ROLE_RECEPTION,
    User::ROLE_SOFTWARE_TECHNICIAN,
    User::ROLE_HARDWARE_TECHNICIAN,
]);
