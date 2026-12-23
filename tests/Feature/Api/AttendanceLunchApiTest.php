<?php

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function lunchApiPayload(array $overrides = []): array
{
    return array_merge([
        'latitude' => 9.0,
        'longitude' => 38.75,
        'accuracy' => 10,
    ], $overrides);
}

test('employee lunch out and in over the api with late minutes', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 08:30', AttendanceRecord::TIMEZONE));
    Sanctum::actingAs($employee);

    $this->postJson('/api/v1/attendance/clock-in', lunchApiPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'clocked_in')
        ->assertJsonPath('data.is_on_lunch', false)
        ->assertJsonPath('data.lunch_allowed_minutes', 60)
        ->assertJsonPath('data.lunch_out_at', null);

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $lunchOut = $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())
        ->assertOk()
        ->assertJsonPath('data.status', 'on_lunch')
        ->assertJsonPath('data.is_on_lunch', true)
        ->assertJsonPath('data.lunch_out_local_time', '13:00')
        ->assertJsonPath('data.expected_lunch_return_local_time', '14:00')
        ->assertJsonPath('data.worked_minutes', 270)
        ->assertJsonPath('data.net_worked_minutes', 270);

    expect(array_key_exists('lunch_out_ip', $lunchOut->json('data')))->toBeFalse()
        ->and(array_key_exists('lunch_out_user_agent', $lunchOut->json('data')))->toBeFalse();

    $this->getJson('/api/v1/attendance')
        ->assertOk()
        ->assertJsonPath('data.today.status', 'on_lunch')
        ->assertJsonPath('data.schedule.lunch_allowed_minutes', 60);

    // Clock out while on lunch is blocked with a stable code.
    $this->postJson('/api/v1/attendance/clock-out', lunchApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'on_lunch');

    // Return outside the geofence is blocked like clock in.
    $this->travelTo(Carbon::parse('2026-12-21 14:18', AttendanceRecord::TIMEZONE));
    $this->postJson('/api/v1/attendance/lunch-in', lunchApiPayload(['latitude' => 9.01]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'outside_geofence');

    $this->postJson('/api/v1/attendance/lunch-in', lunchApiPayload())
        ->assertOk()
        ->assertJsonPath('data.status', 'clocked_in')
        ->assertJsonPath('data.is_on_lunch', false)
        ->assertJsonPath('data.lunch_duration_minutes', 78)
        ->assertJsonPath('data.lunch_late_minutes', 18)
        ->assertJsonPath('data.is_late_back_from_lunch', true);

    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));
    $this->postJson('/api/v1/attendance/clock-out', lunchApiPayload())
        ->assertOk()
        ->assertJsonPath('data.gross_duration_minutes', 600)
        ->assertJsonPath('data.duration_minutes', 522)
        ->assertJsonPath('data.worked_minutes', 522)
        ->assertJsonPath('data.net_worked_minutes', 522);
});

test('lunch api error codes and permissions', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    Sanctum::actingAs($employee);

    $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'not_clocked_in');

    $this->travelTo(Carbon::parse('2026-12-21 08:30', AttendanceRecord::TIMEZONE));
    $this->postJson('/api/v1/attendance/clock-in', lunchApiPayload())->assertCreated();

    $this->postJson('/api/v1/attendance/lunch-in', lunchApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'not_on_lunch');

    $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())->assertOk();
    $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'already_on_lunch');

    $this->travel(30)->minutes();
    $this->postJson('/api/v1/attendance/lunch-in', lunchApiPayload())->assertOk();
    $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'lunch_already_taken');

    $blocked = attendanceEmployee([
        'name' => 'Employee Blocked',
        'permissions' => ['use_attendance' => false],
    ]);
    Sanctum::actingAs($blocked);
    $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())->assertForbidden();
    $this->postJson('/api/v1/attendance/lunch-in', lunchApiPayload())->assertForbidden();
});

test('admin api summary shows on lunch overdue and late back, correction recalculates lunch', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 08:30', AttendanceRecord::TIMEZONE));
    Sanctum::actingAs($employee);
    $this->postJson('/api/v1/attendance/clock-in', lunchApiPayload())->assertCreated();
    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->postJson('/api/v1/attendance/lunch-out', lunchApiPayload())->assertOk();

    $this->travelTo(Carbon::parse('2026-12-21 14:10', AttendanceRecord::TIMEZONE));
    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/admin/attendance')
        ->assertOk()
        ->assertJsonPath('data.summary.on_lunch', 1)
        ->assertJsonPath('data.summary.on_lunch_now.0.lunch_overdue_minutes', 10)
        ->assertJsonPath('data.summary.on_lunch_now.0.expected_lunch_return_local_time', '14:00')
        ->assertJsonPath('data.records.0.status', 'on_lunch')
        ->assertJsonPath('data.records.0.lunch_overdue_minutes', 10);

    Sanctum::actingAs($employee);
    $this->travelTo(Carbon::parse('2026-12-21 14:18', AttendanceRecord::TIMEZONE));
    $this->postJson('/api/v1/attendance/lunch-in', lunchApiPayload())->assertOk();
    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));
    $this->postJson('/api/v1/attendance/clock-out', lunchApiPayload())->assertOk();

    Sanctum::actingAs($admin);
    $this->getJson('/api/v1/admin/attendance?status=lunch_late')
        ->assertOk()
        ->assertJsonPath('data.summary.lunch_late', 1)
        ->assertJsonPath('data.summary.late_back_from_lunch_today.0.lunch_late_minutes', 18)
        ->assertJsonCount(1, 'data.records');

    $record = AttendanceRecord::first();
    $this->putJson("/api/v1/admin/attendance/records/{$record->id}/correction", [
        'clock_in_at' => '2026-12-21 08:30',
        'clock_out_at' => '2026-12-21 18:30',
        'lunch_out_at' => '2026-12-21 13:00',
        'lunch_in_at' => '2026-12-21 14:00',
        'reason' => 'Return was on time',
    ])->assertOk()
        ->assertJsonPath('data.lunch_duration_minutes', 60)
        ->assertJsonPath('data.lunch_late_minutes', 0)
        ->assertJsonPath('data.duration_minutes', 540)
        ->assertJsonPath('data.corrections.0.corrected_lunch_in_at', '2026-12-21T11:00:00.000000Z');

    // Schedule update accepts lunch minutes and keeps them when omitted.
    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5, 6],
        'start_time' => '08:30',
        'end_time' => '18:30',
        'late_grace_minutes' => 0,
        'lunch_allowed_minutes' => 45,
    ])->assertOk()->assertJsonPath('data.lunch_allowed_minutes', 45);

    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5, 6],
        'start_time' => '08:30',
        'end_time' => '18:30',
        'late_grace_minutes' => 0,
    ])->assertOk()->assertJsonPath('data.lunch_allowed_minutes', 45);
});
