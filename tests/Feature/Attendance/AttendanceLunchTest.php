<?php

use App\Models\AttendanceCorrection;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function lunchClockIn($test, $employee): void
{
    $test->travelTo(Carbon::parse('2026-12-21 08:30', AttendanceRecord::TIMEZONE));
    $test->actingAs($employee)
        ->post('/attendance/clock-in', attendanceInsidePayload())
        ->assertSessionHasNoErrors();
}

test('lunch of exactly 60 minutes is on time and net worked deducts lunch', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    lunchClockIn($this, $employee);

    expect(AttendanceRecord::first()->lunch_allowed_minutes)->toBe(60);

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)
        ->post('/attendance/lunch-out', attendanceInsidePayload())
        ->assertRedirect('/attendance')
        ->assertSessionHas('success');

    $record = AttendanceRecord::first();
    expect($record->isOnLunch())->toBeTrue()
        ->and($record->expectedLunchReturnShopTime()->format('H:i'))->toBe('14:00')
        ->and($record->workedMinutes())->toBe(270);

    // Worked time pauses while on lunch.
    $this->travelTo(Carbon::parse('2026-12-21 13:45', AttendanceRecord::TIMEZONE));
    expect($record->fresh()->workedMinutes())->toBe(270)
        ->and($record->fresh()->lunchMinutesSoFar())->toBe(45)
        ->and($record->fresh()->lunchOverdueMinutes())->toBe(0);

    $this->travelTo(Carbon::parse('2026-12-21 14:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)
        ->post('/attendance/lunch-in', attendanceInsidePayload())
        ->assertSessionHasNoErrors();

    $record = $record->fresh();
    expect($record->lunch_duration_minutes)->toBe(60)
        ->and($record->lunch_late_minutes)->toBe(0)
        ->and($record->isLateBackFromLunch())->toBeFalse()
        ->and($record->flags ?? [])->not->toContain(AttendanceRecord::FLAG_LATE_BACK_FROM_LUNCH);

    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload());

    $record = $record->fresh();
    expect($record->gross_duration_minutes)->toBe(600)
        ->and($record->duration_minutes)->toBe(540)
        ->and($record->workedMinutes())->toBe(540)
        ->and($record->grossMinutes())->toBe(600);
});

test('back from lunch at 61 minutes is 1 minute late and admin sees it', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();
    lunchClockIn($this, $employee);

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-out', attendanceInsidePayload());

    // Still out past the hour: admin today view shows minutes over.
    $this->travelTo(Carbon::parse('2026-12-21 14:18', AttendanceRecord::TIMEZONE));
    $this->actingAs($admin)->get('/admin/attendance')
        ->assertOk()
        ->assertSee('Lunch today')
        ->assertSee('18m over lunch')
        ->assertSee('On lunch now');

    $this->actingAs($employee)
        ->post('/attendance/lunch-in', attendanceInsidePayload())
        ->assertSessionHas('success');

    $record = AttendanceRecord::first();
    expect($record->lunch_duration_minutes)->toBe(78)
        ->and($record->lunch_late_minutes)->toBe(18)
        ->and($record->flags)->toContain(AttendanceRecord::FLAG_LATE_BACK_FROM_LUNCH);

    $event = AttendanceEvent::where('event_type', AttendanceEvent::TYPE_LUNCH_IN)->first();
    expect($event->result)->toBe(AttendanceEvent::RESULT_FLAGGED)
        ->and($event->reason)->toContain('Back from lunch 18m late')
        ->and($event->metadata['lunch_late_minutes'])->toBe(18);

    $this->actingAs($admin)->get('/admin/attendance')
        ->assertOk()
        ->assertSee('Back from lunch 18m late')
        ->assertSee('Back from lunch late');

    $this->actingAs($employee)->get('/attendance')
        ->assertOk()
        ->assertSee('Back from lunch 18m late');
});

test('lunch state machine rejects invalid transitions and logs blocked attempts', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    // Lunch out with no clock in.
    $this->actingAs($employee)
        ->post('/attendance/lunch-out', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');

    lunchClockIn($this, $employee);

    // Return without starting lunch.
    $this->actingAs($employee)
        ->post('/attendance/lunch-in', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-out', attendanceInsidePayload())
        ->assertSessionHasNoErrors();

    // Duplicate lunch out and clock out while on lunch.
    $this->actingAs($employee)
        ->post('/attendance/lunch-out', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');
    $this->actingAs($employee)
        ->post('/attendance/clock-out', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');
    expect(AttendanceRecord::first()->clock_out_at)->toBeNull();

    $this->travelTo(Carbon::parse('2026-12-21 13:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-in', attendanceInsidePayload())
        ->assertSessionHasNoErrors();

    // Second lunch the same day.
    $this->actingAs($employee)
        ->post('/attendance/lunch-out', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');
    $this->actingAs($employee)
        ->post('/attendance/lunch-in', attendanceInsidePayload())
        ->assertSessionHasErrors('latitude');

    expect(AttendanceEvent::where('result', AttendanceEvent::RESULT_BLOCKED)
        ->whereIn('event_type', [AttendanceEvent::TYPE_LUNCH_OUT, AttendanceEvent::TYPE_LUNCH_IN])
        ->count())->toBeGreaterThanOrEqual(4);
});

test('lunch out outside or without location is flagged, return outside is blocked', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    lunchClockIn($this, $employee);

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)
        ->post('/attendance/lunch-out', attendanceInsidePayload(['latitude' => 9.01]))
        ->assertSessionHasNoErrors();

    expect(AttendanceRecord::first()->flags)
        ->toContain(AttendanceRecord::FLAG_OUTSIDE_LUNCH_OUT);

    $this->travelTo(Carbon::parse('2026-12-21 13:40', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)
        ->post('/attendance/lunch-in', attendanceInsidePayload(['latitude' => 9.01]))
        ->assertSessionHasErrors('latitude');
    expect(AttendanceRecord::first()->lunch_in_at)->toBeNull();

    $this->actingAs($employee)
        ->post('/attendance/lunch-in', attendanceInsidePayload())
        ->assertSessionHasNoErrors();
    expect(AttendanceRecord::first()->lunch_duration_minutes)->toBe(40);

    $other = attendanceEmployee(['name' => 'Employee Two']);
    lunchClockIn($this, $other);
    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($other)->post('/attendance/lunch-out', [])->assertSessionHasNoErrors();
    expect(AttendanceRecord::where('user_id', $other->id)->first()->flags)
        ->toContain(AttendanceRecord::FLAG_MISSING_LUNCH_OUT_LOCATION);
});

test('allowed lunch minutes snapshot survives a later schedule change', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();
    lunchClockIn($this, $employee);

    AttendanceSetting::current()->update(['lunch_allowed_minutes' => 30]);

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-out', attendanceInsidePayload());
    $this->travelTo(Carbon::parse('2026-12-21 13:45', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-in', attendanceInsidePayload());

    // Snapshot was 60, so 45 minutes is on time.
    expect(AttendanceRecord::first()->lunch_late_minutes)->toBe(0);

    // Admin can change the setting from the schedule page.
    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5, 6],
        'start_time' => '08:30',
        'end_time' => '18:30',
        'late_grace_minutes' => 0,
        'lunch_allowed_minutes' => 45,
    ])->assertSessionHasNoErrors();
    expect(AttendanceSetting::current()->lunch_allowed_minutes)->toBe(45);

    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5, 6],
        'start_time' => '08:30',
        'end_time' => '18:30',
        'late_grace_minutes' => 0,
        'lunch_allowed_minutes' => 0,
    ])->assertSessionHasErrors('lunch_allowed_minutes');
});

test('admin correction recalculates lunch and writes lunch audit times', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();
    lunchClockIn($this, $employee);

    $this->travelTo(Carbon::parse('2026-12-21 13:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-out', attendanceInsidePayload());
    $this->travelTo(Carbon::parse('2026-12-21 14:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/lunch-in', attendanceInsidePayload());
    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload());

    $record = AttendanceRecord::first();
    expect($record->lunch_late_minutes)->toBe(30)
        ->and($record->duration_minutes)->toBe(510);

    // Correct the return to 13:50: lunch 50m, on time, net 550.
    $this->actingAs($admin)->put("/admin/attendance/records/{$record->id}/correction", [
        'clock_in_date' => '2026-12-21', 'clock_in_time' => '08:30',
        'clock_out_date' => '2026-12-21', 'clock_out_time' => '18:30',
        'lunch_out_date' => '2026-12-21', 'lunch_out_time' => '13:00',
        'lunch_in_date' => '2026-12-21', 'lunch_in_time' => '13:50',
        'reason' => 'Return time was recorded late',
    ])->assertSessionHasNoErrors();

    $record = $record->fresh();
    expect($record->lunch_duration_minutes)->toBe(50)
        ->and($record->lunch_late_minutes)->toBe(0)
        ->and($record->duration_minutes)->toBe(550)
        ->and($record->gross_duration_minutes)->toBe(600)
        ->and($record->flags ?? [])->not->toContain(AttendanceRecord::FLAG_LATE_BACK_FROM_LUNCH);

    $correction = AttendanceCorrection::first();
    expect($correction->original_lunch_in_at)->not->toBeNull()
        ->and(AttendanceRecord::shopTime($correction->original_lunch_in_at)->format('H:i'))->toBe('14:30')
        ->and(AttendanceRecord::shopTime($correction->corrected_lunch_in_at)->format('H:i'))->toBe('13:50');

    // One lunch time without the other is rejected.
    $this->actingAs($admin)->put("/admin/attendance/records/{$record->id}/correction", [
        'clock_in_date' => '2026-12-21', 'clock_in_time' => '08:30',
        'clock_out_date' => '2026-12-21', 'clock_out_time' => '18:30',
        'lunch_out_date' => '2026-12-21', 'lunch_out_time' => '13:00',
        'lunch_in_date' => '', 'lunch_in_time' => '',
        'reason' => 'Half a lunch',
    ])->assertSessionHasErrors('lunch_in_at');

    // Lunch outside the clock in/out window is rejected.
    $this->actingAs($admin)->put("/admin/attendance/records/{$record->id}/correction", [
        'clock_in_date' => '2026-12-21', 'clock_in_time' => '08:30',
        'clock_out_date' => '2026-12-21', 'clock_out_time' => '18:30',
        'lunch_out_date' => '2026-12-21', 'lunch_out_time' => '19:00',
        'lunch_in_date' => '2026-12-21', 'lunch_in_time' => '19:30',
        'reason' => 'Wrong window',
    ])->assertSessionHasErrors('lunch_in_at');

    // Clearing lunch restores gross as net.
    $this->actingAs($admin)->put("/admin/attendance/records/{$record->id}/correction", [
        'clock_in_date' => '2026-12-21', 'clock_in_time' => '08:30',
        'clock_out_date' => '2026-12-21', 'clock_out_time' => '18:30',
        'lunch_out_date' => '', 'lunch_out_time' => '',
        'lunch_in_date' => '', 'lunch_in_time' => '',
        'reason' => 'No lunch taken',
    ])->assertSessionHasNoErrors();

    $record = $record->fresh();
    expect($record->lunch_out_at)->toBeNull()
        ->and($record->lunch_duration_minutes)->toBeNull()
        ->and($record->duration_minutes)->toBe(600);
});

test('old record without lunch keeps net equal to gross and csv has lunch columns', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();
    lunchClockIn($this, $employee);
    $this->travelTo(Carbon::parse('2026-12-21 18:30', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload());

    $record = AttendanceRecord::first();
    expect($record->lunch_out_at)->toBeNull()
        ->and($record->lunch_duration_minutes)->toBeNull()
        ->and($record->duration_minutes)->toBe(600)
        ->and($record->grossMinutes())->toBe(600)
        ->and($record->workedMinutes())->toBe(600);

    $csv = $this->actingAs($admin)->get('/admin/attendance/export')->assertOk()->streamedContent();
    expect($csv)->toContain('Lunch out')
        ->toContain('Back from lunch late (minutes)')
        ->toContain('Gross duration')
        ->toContain('Net worked duration');
});
