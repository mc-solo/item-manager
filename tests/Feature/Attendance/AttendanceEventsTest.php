<?php

use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('successful clock in and out create event rows', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 08:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload());

    expect(AttendanceEvent::where('event_type', 'clock_in')->where('result', 'success')->count())->toBe(1)
        ->and(AttendanceEvent::where('event_type', 'clock_out')->where('result', 'success')->count())->toBe(1)
        ->and(AttendanceEvent::first()->user_id)->toBe($employee->id)
        ->and(AttendanceEvent::first()->distance_meters)->not->toBeNull()
        ->and(AttendanceEvent::first()->ip_address)->not->toBeNull();
});

test('blocked outside clock in creates a blocked event visible to admin only', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload(['latitude' => 9.01]))
        ->assertSessionHasErrors('latitude');

    $event = AttendanceEvent::first();
    expect($event->event_type)->toBe('clock_in')
        ->and($event->result)->toBe('blocked')
        ->and($event->reason)->toContain('Clock in is only allowed within')
        ->and($event->distance_meters)->toBeGreaterThan(1000)
        ->and(AttendanceRecord::count())->toBe(0);

    $this->actingAs($employee)->get('/admin/attendance/events')->assertForbidden();

    $this->actingAs($admin)->get('/admin/attendance/events')
        ->assertOk()
        ->assertSee('Attendance events')
        ->assertSee('Blocked')
        ->assertSee('Clock in is only allowed within');

    $this->actingAs($admin)->get('/admin/attendance/events?result=blocked')
        ->assertOk()
        ->assertSee('Employee One');

    $this->actingAs($admin)->get('/admin/attendance/events?result=success')
        ->assertOk()
        ->assertSee('No attendance events match these filters');
});

test('duplicate clock in and clock out without open record create blocked events', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload());
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());

    expect(AttendanceEvent::where('result', 'blocked')->count())->toBe(2)
        ->and(AttendanceEvent::where('result', 'blocked')->pluck('reason')->implode(' '))
        ->toContain('not clocked in')
        ->toContain('already clocked in');
});

test('outside clock out and non-working day clock in create flagged events', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-20 10:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload(['latitude' => 9.01]));

    $events = AttendanceEvent::orderBy('id')->get();
    expect($events[0]->result)->toBe('flagged')
        ->and($events[0]->reason)->toContain('non-working day')
        ->and($events[1]->result)->toBe('flagged')
        ->and($events[1]->reason)->toContain('outside the area');
});

test('correction location and schedule changes create events', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();

    $this->actingAs($admin)->post('/admin/attendance/locations', [
        'name' => 'Main workplace', 'latitude' => 9.0, 'longitude' => 38.75,
        'radius_meters' => 100, 'is_active' => 1,
    ]);
    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5, 6],
        'start_time' => '08:30', 'end_time' => '18:30', 'late_grace_minutes' => 0,
    ]);

    $this->travelTo(Carbon::parse('2026-12-21 09:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $record = AttendanceRecord::first();

    $this->actingAs($admin)->put("/admin/attendance/records/{$record->id}/correction", [
        'clock_in_date' => '2026-12-21', 'clock_in_time' => '08:30',
        'clock_out_date' => '2026-12-21', 'clock_out_time' => '18:30',
        'reason' => 'Forgot to clock in on time',
    ]);

    expect(AttendanceEvent::where('event_type', 'location_created')->count())->toBe(1)
        ->and(AttendanceEvent::where('event_type', 'schedule_updated')->count())->toBe(1)
        ->and(AttendanceEvent::where('event_type', 'correction')->count())->toBe(1)
        ->and(AttendanceEvent::where('event_type', 'correction')->first()->actor_id)->toBe($admin->id)
        ->and(AttendanceEvent::where('event_type', 'correction')->first()->user_id)->toBe($employee->id);
});

test('late record renders red late flag in admin table and on-time does not', function () {
    $admin = attendanceAdmin();
    $late = attendanceEmployee();
    $onTime = attendanceEmployee(['name' => 'Employee Two']);
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 08:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($onTime)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->travelTo(Carbon::parse('2026-12-21 08:54', AttendanceRecord::TIMEZONE));
    $this->actingAs($late)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->actingAs($admin)->get('/admin/attendance')
        ->assertOk()
        ->assertSee('Late 24m')
        ->assertSee('att-badge-late', false)
        ->assertSee('On time')
        ->assertSee('08:30 to 18:30');

    $this->actingAs($admin)->get('/admin/attendance?status=late')
        ->assertOk()
        ->assertSee('Employee One')
        ->assertSee('Late 24m');

    $response = $this->actingAs($admin)->get('/admin/attendance/export?status=late');
    expect($response->streamedContent())
        ->toContain('Late 24m')
        ->toContain('08:30')
        ->toContain('18:30');

    $this->actingAs($late)->get('/attendance')
        ->assertOk()
        ->assertSee('Late 24m')
        ->assertSee('att-badge-late', false);
});
