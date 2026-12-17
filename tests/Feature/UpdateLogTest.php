<?php

use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/updates')->assertRedirect('/login');
});

test('authenticated users can see the update log', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/updates')->assertOk()
        ->assertSee('Updates')
        ->assertSee('v1.0.0')
        ->assertSee('Baseline release', false);
});
