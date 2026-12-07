<?php

use App\Models\Device;
use App\Models\User;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

test('an expired session sends the user back to log in instead of a 419 page', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $device = Device::factory()->create(['repair_status' => 'completed', 'amount' => 1000]);

    // A form submitted with a stale token, as happens when the
    // session times out on an already open page. CSRF checks are
    // skipped while the app runs in testing, so flip the
    // environment for this request to get the real check.
    app()->detectEnvironment(fn () => 'production');

    $response = $this->actingAs($admin)->post("/devices/{$device->id}/payments", [
        'amount' => '100',
        'type' => 'cash',
        'payment_method' => 'Cash',
        '_token' => 'stale-token',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHas('status', 'Your session expired. Please log in again.');
});
