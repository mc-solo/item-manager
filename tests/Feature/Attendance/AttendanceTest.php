<?php

use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function attendanceAdmin(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Admin User',
        'role' => User::ROLE_ADMIN,
    ], $attributes));
}

function attendanceEmployee(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Employee One',
        'role' => User::ROLE_RECEPTION,
    ], $attributes));
}

function attendanceLocation(array $attributes = []): AttendanceLocation
{
    return AttendanceLocation::create(array_merge([
        'name' => 'Main workplace',
        'latitude' => 9.0,
        'longitude' => 38.75,
        'radius_meters' => 100,
        'is_active' => true,
    ], $attributes));
}

function attendanceInsidePayload(array $overrides = []): array
{
    return array_merge([
        'latitude' => 9.0,
        'longitude' => 38.75,
        'accuracy_meters' => 10,
    ], $overrides);
}

test('guests are redirected to login', function () {
    $this->get('/attendance')->assertRedirect('/login');
    $this->get('/admin/attendance')->assertRedirect('/login');
});

test('employee can clock in inside the geofence and clock out', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload())
        ->assertRedirect('/attendance')
        ->assertSessionHas('success');

    $record = AttendanceRecord::first();
    expect($record)->not->toBeNull()
        ->and($record->user_id)->toBe($employee->id)
        ->and($record->clock_out_at)->toBeNull()
        ->and($record->attendance_date->format('Y-m-d'))
        ->toBe(now(AttendanceRecord::TIMEZONE)->format('Y-m-d'))
        ->and($record->clock_in_distance_meters)->toBeLessThan(1);

    $this->travel(2)->hours();

    $this->actingAs($employee)
        ->post('/attendance/clock-out', attendanceInsidePayload())
        ->assertRedirect('/attendance')
        ->assertSessionHas('success');

    expect($record->fresh()->clock_out_at)->not->toBeNull()
        ->and($record->fresh()->duration_minutes)->toBe(120);
});

test('clock in outside the geofence is blocked with a distance message', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload(['latitude' => 9.01]))
        ->assertSessionHasErrors('latitude');

    expect(AttendanceRecord::count())->toBe(0);
});

test('gps accuracy allowance helps indoors but is capped', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    // About 150m away with 60m accuracy: effective 90m, inside 100m.
    $this->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload([
            'latitude' => 9.00135,
            'accuracy_meters' => 60,
        ]))
        ->assertSessionHasNoErrors();

    expect(AttendanceRecord::count())->toBe(1);

    $other = attendanceEmployee(['name' => 'Employee Two']);

    // About 250m away with 500m accuracy: allowance caps at 100m,
    // effective 150m, still outside.
    $this->actingAs($other)
        ->post('/attendance/clock-in', attendanceInsidePayload([
            'latitude' => 9.00225,
            'accuracy_meters' => 500,
        ]))
        ->assertSessionHasErrors('latitude');

    expect(AttendanceRecord::count())->toBe(1);
});

test('duplicate clock in and clock out without an open record are blocked', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->actingAs($employee)
        ->post('/attendance/clock-out', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');

    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');

    expect(AttendanceRecord::count())->toBe(1);
});

test('clock out outside the area is allowed but flagged', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->actingAs($employee)
        ->post('/attendance/clock-out', attendanceInsidePayload(['latitude' => 9.01]))
        ->assertSessionHasNoErrors();

    $record = AttendanceRecord::first();
    expect($record->clock_out_at)->not->toBeNull()
        ->and($record->flags)->toContain(AttendanceRecord::FLAG_OUTSIDE_CLOCK_OUT);
});

test('clock out without location evidence is allowed but flagged', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->actingAs($employee)->post('/attendance/clock-out', [])->assertSessionHasNoErrors();

    expect(AttendanceRecord::first()->flags)
        ->toContain(AttendanceRecord::FLAG_MISSING_CLOCK_OUT_LOCATION);
});

test('poor accuracy and repeated coordinates and device change are flagged', function () {
    $employee = attendanceEmployee();
    attendanceLocation(['radius_meters' => 500]);

    $this->actingAs($employee)
        ->withHeader('User-Agent', 'Device A')
        ->post('/attendance/clock-in', attendanceInsidePayload(['accuracy_meters' => 150]));
    $this->actingAs($employee)
        ->withHeader('User-Agent', 'Device A')
        ->post('/attendance/clock-out', attendanceInsidePayload());

    expect(AttendanceRecord::first()->flags)->toContain(AttendanceRecord::FLAG_POOR_ACCURACY);

    $this->actingAs($employee)
        ->withHeader('User-Agent', 'Device B')
        ->post('/attendance/clock-in', attendanceInsidePayload());

    $second = AttendanceRecord::latest('id')->first();
    expect($second->flags)->toContain(AttendanceRecord::FLAG_REPEATED_COORDINATES)
        ->and($second->flags)->toContain(AttendanceRecord::FLAG_DEVICE_CHANGE);
});

test('no active location blocks clock in and shows a setup message', function () {
    $employee = attendanceEmployee();
    attendanceLocation(['is_active' => false]);

    $this->actingAs($employee)->get('/attendance')
        ->assertOk()
        ->assertSee('No attendance location is set up yet');

    $this->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');

    expect(AttendanceRecord::count())->toBe(0);
});

test('employee only sees their own attendance', function () {
    $employee = attendanceEmployee();
    $other = attendanceEmployee(['name' => 'Employee Two']);
    attendanceLocation();

    $this->actingAs($other)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->actingAs($employee)->get('/attendance')
        ->assertOk()
        ->assertSee('Not clocked in yet')
        ->assertDontSee('You are clocked in');
});

test('non admin gets 403 on admin attendance routes directly', function () {
    $employee = attendanceEmployee();
    $location = attendanceLocation();

    $this->actingAs($employee)->get('/admin/attendance')->assertForbidden();
    $this->actingAs($employee)->get('/admin/attendance/export')->assertForbidden();
    $this->actingAs($employee)->get('/admin/attendance/locations')->assertForbidden();
    $this->actingAs($employee)->post('/admin/attendance/locations', [
        'name' => 'Other place', 'latitude' => 9, 'longitude' => 38.75, 'radius_meters' => 100,
    ])->assertForbidden();
    $this->actingAs($employee)
        ->patch("/admin/attendance/locations/{$location->id}/toggle")
        ->assertForbidden();
});

test('admin can manage locations', function () {
    $admin = attendanceAdmin();

    $this->actingAs($admin)->get('/admin/attendance/locations')
        ->assertOk()
        ->assertSee('No active attendance location yet');

    $this->actingAs($admin)->post('/admin/attendance/locations', [
        'name' => 'Main workplace',
        'latitude' => 9.0,
        'longitude' => 38.75,
        'radius_meters' => 100,
        'is_active' => 1,
    ])->assertRedirect('/admin/attendance/locations');

    $location = AttendanceLocation::first();
    expect($location->is_active)->toBeTrue();

    $this->actingAs($admin)->put("/admin/attendance/locations/{$location->id}", [
        'name' => 'Updated workplace',
        'latitude' => 9.001,
        'longitude' => 38.751,
        'radius_meters' => 150,
        'is_active' => 1,
    ])->assertRedirect('/admin/attendance/locations');

    expect($location->fresh()->name)->toBe('Updated workplace')
        ->and($location->fresh()->radius_meters)->toBe(150);

    $this->actingAs($admin)
        ->patch("/admin/attendance/locations/{$location->id}/toggle")
        ->assertRedirect('/admin/attendance/locations');
    expect($location->fresh()->is_active)->toBeFalse();

    $this->actingAs($admin)->patch("/admin/attendance/locations/{$location->id}/toggle");
    expect($location->fresh()->is_active)->toBeTrue();
});

test('admin report shows summary flags filters and export', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    $other = attendanceEmployee(['name' => 'Employee Two', 'role' => User::ROLE_SOFTWARE_TECHNICIAN]);
    attendanceLocation();

    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload(['latitude' => 9.01]));

    $this->actingAs($admin)->get('/admin/attendance')
        ->assertOk()
        ->assertSee('Attendance report')
        ->assertSee('Employee One')
        ->assertSee('Clocked out outside the area')
        ->assertSee('Flagged today');

    $this->actingAs($admin)->get("/admin/attendance?user_id={$other->id}")
        ->assertOk()
        ->assertSee('No attendance records match these filters');

    $this->actingAs($admin)->get('/admin/attendance?role=software_technician')
        ->assertOk()
        ->assertSee('No attendance records match these filters');

    $this->actingAs($admin)->get('/admin/attendance?status=flagged')
        ->assertOk()
        ->assertSee('Employee One');

    $today = now(AttendanceRecord::TIMEZONE)->format('Y-m-d');
    $this->actingAs($admin)->get("/admin/attendance?date_from={$today}&date_to={$today}")
        ->assertOk()
        ->assertSee('Employee One');

    $response = $this->actingAs($admin)->get('/admin/attendance/export?status=flagged');
    $response->assertOk();
    expect($response->streamedContent())
        ->toContain('Employee,Role,Date')
        ->toContain('Employee One')
        ->toContain('Clocked out outside the area');
});

test('admin correction needs a reason, writes an audit record and recalculates duration', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $record = AttendanceRecord::first();

    $this->actingAs($admin)
        ->put("/admin/attendance/records/{$record->id}/correction", [
            'clock_in_at' => '2026-12-21T08:00',
            'clock_out_at' => '2026-12-21T17:00',
        ])
        ->assertSessionHasErrors('reason');

    $this->actingAs($admin)
        ->put("/admin/attendance/records/{$record->id}/correction", [
            'clock_in_at' => '2026-12-21T17:00',
            'clock_out_at' => '2026-12-21T08:00',
            'reason' => 'Wrong times entered',
        ])
        ->assertSessionHasErrors('clock_out_at');

    $this->actingAs($admin)
        ->put("/admin/attendance/records/{$record->id}/correction", [
            'clock_in_at' => '2026-12-21T08:00',
            'clock_out_at' => '2026-12-21T17:30',
            'reason' => 'Forgot to clock out',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $record->refresh();
    expect($record->duration_minutes)->toBe(570)
        ->and($record->clockInShopTime()->format('Y-m-d H:i'))->toBe('2026-12-21 08:00')
        ->and($record->corrections)->toHaveCount(1)
        ->and($record->corrections->first()->reason)->toBe('Forgot to clock out')
        ->and($record->corrections->first()->corrected_by)->toBe($admin->id)
        ->and($record->corrections->first()->original_clock_out_at)->toBeNull();
});

test('employee cannot correct attendance', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $record = AttendanceRecord::first();

    $this->actingAs($employee)
        ->put("/admin/attendance/records/{$record->id}/correction", [
            'clock_in_at' => '2026-12-21T08:00',
            'reason' => 'Please fix',
        ])
        ->assertForbidden();
});

test('attendance permission defaults work for null and custom permission maps', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    $technician = attendanceEmployee(['role' => User::ROLE_HARDWARE_TECHNICIAN]);

    expect($admin->canUseAttendance())->toBeTrue()
        ->and($admin->canViewAllAttendance())->toBeTrue()
        ->and($admin->canManageAttendance())->toBeTrue()
        ->and($employee->canUseAttendance())->toBeTrue()
        ->and($employee->canViewAllAttendance())->toBeFalse()
        ->and($employee->canManageAttendance())->toBeFalse()
        ->and($technician->canUseAttendance())->toBeTrue();

    // A custom map saved before attendance existed has no
    // attendance keys; role defaults must still apply.
    $custom = attendanceEmployee(['permissions' => ['export_orders' => true]]);
    expect($custom->canUseAttendance())->toBeTrue()
        ->and($custom->canManageAttendance())->toBeFalse();

    $blocked = attendanceEmployee(['permissions' => ['use_attendance' => false]]);
    expect($blocked->canUseAttendance())->toBeFalse();
    $this->actingAs($blocked)->get('/attendance')->assertForbidden();
});
