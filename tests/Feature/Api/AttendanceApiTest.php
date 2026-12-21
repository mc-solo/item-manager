<?php

use App\Models\AttendanceCorrection;
use App\Models\AttendanceEvent;
use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Laravel\Sanctum\Sanctum;

uses(Illuminate\Foundation\Testing\RefreshDatabase::class);

function attendanceApiPayload(array $overrides = []): array
{
    return array_merge([
        'latitude' => 9.0,
        'longitude' => 38.75,
        'accuracy' => 10,
    ], $overrides);
}

test('unauthenticated attendance api requests return 401', function () {
    $this->getJson('/api/v1/attendance')->assertUnauthorized();
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())->assertUnauthorized();
    $this->postJson('/api/v1/attendance/clock-out', attendanceApiPayload())->assertUnauthorized();
    $this->getJson('/api/v1/admin/attendance')->assertUnauthorized();
    $this->getJson('/api/v1/admin/attendance/events')->assertUnauthorized();
    $this->getJson('/api/v1/admin/attendance/locations')->assertUnauthorized();
    $this->getJson('/api/v1/admin/attendance/schedule')->assertUnauthorized();
});

test('employee gets today status schedule active locations and own history', function () {
    $employee = attendanceEmployee();
    $location = attendanceLocation();
    attendanceLocation(['name' => 'Inactive workplace', 'is_active' => false]);

    // Monday 2026-12-21, 24 minutes after the 08:30 start.
    $this->travelTo(Carbon::parse('2026-12-21 08:54', AttendanceRecord::TIMEZONE));
    Sanctum::actingAs($employee);

    $this->getJson('/api/v1/attendance')
        ->assertOk()
        ->assertJsonPath('data.today.date', '2026-12-21')
        ->assertJsonPath('data.today.is_working_day', true)
        ->assertJsonPath('data.today.status', 'not_clocked_in')
        ->assertJsonPath('data.today.open_record', null)
        ->assertJsonPath('data.schedule.working_days', [1, 2, 3, 4, 5, 6])
        ->assertJsonPath('data.schedule.start_time', '08:30')
        ->assertJsonPath('data.schedule.end_time', '18:30')
        ->assertJsonPath('data.schedule.late_grace_minutes', 0)
        ->assertJsonCount(1, 'data.locations')
        ->assertJsonPath('data.locations.0.id', $location->id)
        ->assertJsonPath('data.locations.0.radius_meters', 100)
        ->assertJsonCount(0, 'data.history')
        ->assertJsonPath('meta.total', 0);

    $clockIn = $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())
        ->assertCreated()
        ->assertJsonPath('data.status', 'clocked_in')
        ->assertJsonPath('data.is_open', true)
        ->assertJsonPath('data.attendance_date', '2026-12-21')
        ->assertJsonPath('data.clock_in_at', '2026-12-21T05:54:00.000000Z')
        ->assertJsonPath('data.clock_in_local_time', '08:54')
        ->assertJsonPath('data.expected_start_local_time', '08:30')
        ->assertJsonPath('data.expected_end_local_time', '18:30')
        ->assertJsonPath('data.late_minutes', 24)
        ->assertJsonPath('data.is_late', true)
        ->assertJsonPath('data.location.id', $location->id)
        ->assertJsonPath('data.clock_in_accuracy_meters', 10);

    expect($clockIn->json('data.clock_in_distance_meters'))->toBeLessThan(1)
        ->and(array_key_exists('clock_in_ip', $clockIn->json('data')))->toBeFalse()
        ->and(array_key_exists('clock_in_user_agent', $clockIn->json('data')))->toBeFalse();

    $this->getJson('/api/v1/attendance')
        ->assertOk()
        ->assertJsonPath('data.today.status', 'clocked_in')
        ->assertJsonPath('data.today.open_record.id', $clockIn->json('data.id'))
        ->assertJsonCount(1, 'data.today.records')
        ->assertJsonCount(1, 'data.history');

    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));

    $this->postJson('/api/v1/attendance/clock-out', attendanceApiPayload())
        ->assertOk()
        ->assertJsonPath('data.status', 'clocked_out')
        ->assertJsonPath('data.is_open', false)
        ->assertJsonPath('data.clock_out_local_time', '18:30')
        ->assertJsonPath('data.duration_minutes', 576)
        ->assertJsonPath('data.worked_minutes', 576)
        ->assertJsonPath('data.late_minutes', 24)
        ->assertJsonPath('data.early_leave_minutes', 0)
        ->assertJsonPath('data.overtime_minutes', 0);

    // History filters.
    $this->getJson('/api/v1/attendance?date_from=2026-12-21&date_to=2026-12-21&status=closed')
        ->assertOk()->assertJsonCount(1, 'data.history');
    $this->getJson('/api/v1/attendance?date_from=2026-12-22&date_to=2026-12-22')
        ->assertOk()->assertJsonCount(0, 'data.history')->assertJsonPath('meta.total', 0);
    $this->getJson('/api/v1/attendance?status=open')
        ->assertOk()->assertJsonCount(0, 'data.history');
    $this->getJson('/api/v1/attendance?per_page=1')
        ->assertOk()->assertJsonPath('meta.per_page', 1)->assertJsonPath('meta.total', 1);
    $this->getJson('/api/v1/attendance?status=bogus')->assertUnprocessable();
});

test('clock in outside the geofence is blocked with distance and a blocked event', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    Sanctum::actingAs($employee);

    $response = $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload(['latitude' => 9.01]))
        ->assertUnprocessable()
        ->assertJsonPath('code', 'outside_geofence')
        ->assertJsonPath('radius_meters', 100)
        ->assertJsonValidationErrors('latitude');

    expect($response->json('distance_meters'))->toBeGreaterThan(1000)
        ->and($response->json('message'))->toContain('Clock in is only allowed within 100m')
        ->and(AttendanceRecord::count())->toBe(0);

    $event = AttendanceEvent::first();
    expect($event->event_type)->toBe('clock_in')
        ->and($event->result)->toBe('blocked')
        ->and($event->user_id)->toBe($employee->id)
        ->and($event->distance_meters)->toBeGreaterThan(1000);
});

test('duplicate clock in, clock out with no open record, and no active location return 422 codes', function () {
    $employee = attendanceEmployee();
    Sanctum::actingAs($employee);

    // No location set up yet.
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'no_active_location');

    attendanceLocation();

    $this->postJson('/api/v1/attendance/clock-out', attendanceApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'not_clocked_in');

    // The web field name accuracy_meters works as an alias.
    $this->postJson('/api/v1/attendance/clock-in', attendanceInsidePayload())->assertCreated();

    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())
        ->assertUnprocessable()
        ->assertJsonPath('code', 'already_clocked_in');

    expect(AttendanceRecord::count())->toBe(1)
        ->and(AttendanceEvent::where('result', 'blocked')->count())->toBe(3);
});

test('clock out without location evidence is allowed but flagged', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    Sanctum::actingAs($employee);

    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())->assertCreated();

    $this->postJson('/api/v1/attendance/clock-out', [])
        ->assertOk()
        ->assertJsonPath('data.status', 'clocked_out')
        ->assertJsonFragment(['flags' => [AttendanceRecord::FLAG_MISSING_CLOCK_OUT_LOCATION]]);
});

test('employee history is isolated and admin endpoints are forbidden', function () {
    $employee = attendanceEmployee();
    $other = attendanceEmployee(['name' => 'Employee Two']);
    $location = attendanceLocation();

    Sanctum::actingAs($other);
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())->assertCreated();

    Sanctum::actingAs($employee);
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())->assertCreated();

    $response = $this->getJson('/api/v1/attendance')->assertOk();
    expect($response->json('meta.total'))->toBe(1)
        ->and($response->json('data.history.0.employee_id'))->toBe($employee->id)
        ->and(collect($response->json('data.today.records'))->pluck('employee_id')->unique()->all())
        ->toBe([$employee->id]);

    $record = AttendanceRecord::where('user_id', $other->id)->first();

    $this->getJson('/api/v1/admin/attendance')->assertForbidden();
    $this->getJson('/api/v1/admin/attendance/events')->assertForbidden();
    $this->getJson('/api/v1/admin/attendance/locations')->assertForbidden();
    $this->postJson('/api/v1/admin/attendance/locations', [
        'name' => 'Other workplace', 'latitude' => 9.0, 'longitude' => 38.75,
    ])->assertForbidden();
    $this->patchJson("/api/v1/admin/attendance/locations/{$location->id}", ['is_active' => false])
        ->assertForbidden();
    $this->getJson('/api/v1/admin/attendance/schedule')->assertForbidden();
    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1, 2, 3], 'start_time' => '09:00',
        'end_time' => '17:00', 'late_grace_minutes' => 5,
    ])->assertForbidden();
    $this->putJson("/api/v1/admin/attendance/records/{$record->id}/correction", [
        'clock_in_at' => '2026-12-21 08:30', 'reason' => 'Please fix',
    ])->assertForbidden();

    // Without the use_attendance toggle, own attendance is closed too.
    $blocked = attendanceEmployee(['name' => 'Employee Three', 'permissions' => ['use_attendance' => false]]);
    Sanctum::actingAs($blocked);
    $this->getJson('/api/v1/attendance')->assertForbidden();
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())->assertForbidden();
});

test('admin report summary filters and events include evidence', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    $other = attendanceEmployee(['name' => 'Employee Two', 'role' => User::ROLE_SOFTWARE_TECHNICIAN]);
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 08:54', AttendanceRecord::TIMEZONE));
    Sanctum::actingAs($employee);
    $this->withHeader('User-Agent', 'Test Device')
        ->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())->assertCreated();
    $this->postJson('/api/v1/attendance/clock-out', attendanceApiPayload(['latitude' => 9.01]))
        ->assertOk();

    // A blocked attempt for the events filter.
    Sanctum::actingAs($other);
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload(['latitude' => 9.01]))
        ->assertUnprocessable();

    Sanctum::actingAs($admin);

    $report = $this->getJson('/api/v1/admin/attendance')
        ->assertOk()
        ->assertJsonPath('data.summary.date', '2026-12-21')
        ->assertJsonPath('data.summary.is_working_day', true)
        ->assertJsonPath('data.summary.clocked_out', 1)
        ->assertJsonPath('data.summary.late', 1)
        ->assertJsonPath('data.summary.flagged', 1)
        ->assertJsonPath('data.has_active_location', true)
        ->assertJsonCount(1, 'data.records')
        ->assertJsonPath('data.records.0.employee_id', $employee->id)
        ->assertJsonPath('data.records.0.late_minutes', 24)
        ->assertJsonPath('meta.total', 1);

    // Admin records carry the evidence employee responses omit.
    expect($report->json('data.records.0.clock_in_ip'))->not->toBeNull()
        ->and($report->json('data.records.0.clock_in_user_agent'))->toBe('Test Device')
        ->and(collect($report->json('data.summary.absent'))->pluck('id'))
        ->toContain($admin->id, $other->id);

    $this->getJson("/api/v1/admin/attendance?employee_id={$other->id}")
        ->assertOk()->assertJsonCount(0, 'data.records');
    $this->getJson('/api/v1/admin/attendance?role=software_technician')
        ->assertOk()->assertJsonCount(0, 'data.records');
    $this->getJson('/api/v1/admin/attendance?status=flagged&date_from=2026-12-21&date_to=2026-12-21')
        ->assertOk()->assertJsonCount(1, 'data.records')
        ->assertJsonPath('data.absent_for_date.date', '2026-12-21');
    $this->getJson('/api/v1/admin/attendance?flagged=1')
        ->assertOk()->assertJsonCount(1, 'data.records');
    $this->getJson('/api/v1/admin/attendance?flagged=false')
        ->assertOk()->assertJsonCount(1, 'data.records');
    $this->getJson('/api/v1/admin/attendance?employee_id=999999')->assertUnprocessable();

    $events = $this->getJson('/api/v1/admin/attendance/events?result=blocked')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.employee_id', $other->id)
        ->assertJsonPath('data.0.event_type', 'clock_in')
        ->assertJsonPath('data.0.result', 'blocked');

    expect($events->json('data.0.distance_meters'))->toBeGreaterThan(1000)
        ->and(array_key_exists('ip_address', $events->json('data.0')))->toBeTrue()
        ->and(array_key_exists('user_agent', $events->json('data.0')))->toBeTrue();

    $this->getJson("/api/v1/admin/attendance/events?employee_id={$employee->id}&event_type=clock_out&date_from=2026-12-21&date_to=2026-12-21")
        ->assertOk()->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.result', 'flagged');
});

test('admin locations crud deactivate and read permissions', function () {
    $admin = attendanceAdmin();
    $viewer = attendanceEmployee([
        'name' => 'Viewer User',
        'permissions' => ['view_all_attendance' => true],
    ]);
    $manager = attendanceEmployee([
        'name' => 'Manager User',
        'permissions' => ['manage_attendance' => true],
    ]);

    Sanctum::actingAs($admin);

    // Radius defaults to 50 and the location starts active.
    $created = $this->postJson('/api/v1/admin/attendance/locations', [
        'name' => 'Main workplace', 'latitude' => 9.0, 'longitude' => 38.75,
    ])->assertCreated()
        ->assertJsonPath('data.radius_meters', 50)
        ->assertJsonPath('data.is_active', true);

    $locationId = $created->json('data.id');

    $this->postJson('/api/v1/admin/attendance/locations', [
        'name' => 'Bad workplace', 'latitude' => 999, 'longitude' => 38.75,
    ])->assertUnprocessable()->assertJsonValidationErrors('latitude');

    $this->putJson("/api/v1/admin/attendance/locations/{$locationId}", [
        'name' => 'Updated workplace', 'radius_meters' => 150,
    ])->assertOk()
        ->assertJsonPath('data.name', 'Updated workplace')
        ->assertJsonPath('data.radius_meters', 150)
        ->assertJsonPath('data.is_active', true);

    // View-all can read locations but cannot write them.
    Sanctum::actingAs($viewer);
    $this->getJson('/api/v1/admin/attendance/locations')
        ->assertOk()->assertJsonCount(1, 'data');
    $this->patchJson("/api/v1/admin/attendance/locations/{$locationId}", ['is_active' => false])
        ->assertForbidden();

    // Manage can read and deactivate with a partial PATCH.
    Sanctum::actingAs($manager);
    $this->getJson('/api/v1/admin/attendance/locations')->assertOk();
    $this->patchJson("/api/v1/admin/attendance/locations/{$locationId}", ['is_active' => false])
        ->assertOk()->assertJsonPath('data.is_active', false);
    expect(AttendanceLocation::find($locationId)->is_active)->toBeFalse();

    // With no active location left, clock in is blocked again.
    $employee = attendanceEmployee();
    Sanctum::actingAs($employee);
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())
        ->assertUnprocessable()->assertJsonPath('code', 'no_active_location');

    expect(AttendanceEvent::where('event_type', 'location_created')->count())->toBe(1)
        ->and(AttendanceEvent::where('event_type', 'location_updated')->count())->toBe(2);
});

test('admin schedule get update validation and read permissions', function () {
    $admin = attendanceAdmin();
    $viewer = attendanceEmployee([
        'name' => 'Viewer User',
        'permissions' => ['view_all_attendance' => true],
    ]);
    $manager = attendanceEmployee([
        'name' => 'Manager User',
        'permissions' => ['manage_attendance' => true],
    ]);

    Sanctum::actingAs($viewer);
    $this->getJson('/api/v1/admin/attendance/schedule')
        ->assertOk()
        ->assertJsonPath('data.working_days', [1, 2, 3, 4, 5, 6])
        ->assertJsonPath('data.start_time', '08:30')
        ->assertJsonPath('data.end_time', '18:30');
    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5], 'start_time' => '09:00',
        'end_time' => '17:30', 'late_grace_minutes' => 10,
    ])->assertForbidden();

    Sanctum::actingAs($manager);
    $this->getJson('/api/v1/admin/attendance/schedule')->assertOk();

    Sanctum::actingAs($admin);
    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5], 'start_time' => '09:00',
        'end_time' => '17:30', 'late_grace_minutes' => 10,
    ])->assertOk()
        ->assertJsonPath('data.working_days', [1, 2, 3, 4, 5])
        ->assertJsonPath('data.start_time', '09:00')
        ->assertJsonPath('data.end_time', '17:30')
        ->assertJsonPath('data.late_grace_minutes', 10);

    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1], 'start_time' => '9:00 AM',
        'end_time' => '17:30', 'late_grace_minutes' => 0,
    ])->assertUnprocessable()->assertJsonValidationErrors('start_time');

    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [1], 'start_time' => '17:30',
        'end_time' => '09:00', 'late_grace_minutes' => 0,
    ])->assertUnprocessable()->assertJsonValidationErrors('end_time');

    $this->putJson('/api/v1/admin/attendance/schedule', [
        'working_days' => [8], 'start_time' => '09:00',
        'end_time' => '17:30', 'late_grace_minutes' => 0,
    ])->assertUnprocessable();

    expect(AttendanceEvent::where('event_type', 'schedule_updated')->count())->toBe(1);
});

test('admin correction requires reason writes audit and recalculates', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 09:00', AttendanceRecord::TIMEZONE));
    Sanctum::actingAs($employee);
    $this->postJson('/api/v1/attendance/clock-in', attendanceApiPayload())
        ->assertCreated()->assertJsonPath('data.late_minutes', 30);
    $record = AttendanceRecord::first();

    Sanctum::actingAs($admin);

    $this->putJson("/api/v1/admin/attendance/records/{$record->id}/correction", [
        'clock_in_at' => '2026-12-21 08:30',
        'clock_out_at' => '2026-12-21 18:30',
    ])->assertUnprocessable()->assertJsonValidationErrors('reason');

    $this->putJson("/api/v1/admin/attendance/records/{$record->id}/correction", [
        'clock_in_at' => '2026-12-21 18:30',
        'clock_out_at' => '2026-12-21 08:30',
        'reason' => 'Wrong times entered',
    ])->assertUnprocessable()->assertJsonValidationErrors('clock_out_at');

    // ISO with offset for clock in, naive shop-local for clock out.
    $this->putJson("/api/v1/admin/attendance/records/{$record->id}/correction", [
        'clock_in_at' => '2026-12-21T05:30:00Z',
        'clock_out_at' => '2026-12-21 18:30',
        'reason' => 'Forgot to clock in on time',
    ])->assertOk()
        ->assertJsonPath('data.clock_in_local_time', '08:30')
        ->assertJsonPath('data.clock_out_local_time', '18:30')
        ->assertJsonPath('data.late_minutes', 0)
        ->assertJsonPath('data.is_late', false)
        ->assertJsonPath('data.duration_minutes', 600)
        ->assertJsonPath('data.worked_minutes', 600)
        ->assertJsonPath('data.corrections.0.reason', 'Forgot to clock in on time')
        ->assertJsonPath('data.corrections.0.corrected_by', $admin->id);

    expect(AttendanceCorrection::count())->toBe(1)
        ->and(AttendanceCorrection::first()->original_clock_out_at)->toBeNull()
        ->and(AttendanceEvent::where('event_type', 'correction')->count())->toBe(1)
        ->and(AttendanceEvent::where('event_type', 'correction')->first()->actor_id)->toBe($admin->id)
        ->and(AttendanceEvent::where('event_type', 'correction')->first()->user_id)->toBe($employee->id);

    // POST works too, and omitting clock_out_at reopens the record.
    $this->postJson("/api/v1/admin/attendance/records/{$record->id}/correction", [
        'clock_in_at' => '2026-12-21T08:45',
        'reason' => 'Still at work',
    ])->assertOk()
        ->assertJsonPath('data.status', 'clocked_in')
        ->assertJsonPath('data.clock_out_at', null)
        ->assertJsonPath('data.duration_minutes', null)
        ->assertJsonPath('data.late_minutes', 15);

    expect(AttendanceCorrection::count())->toBe(2);
});
