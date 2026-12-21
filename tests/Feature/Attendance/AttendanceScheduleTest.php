<?php

use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('default schedule is monday to saturday 08:30 to 18:30 with no grace', function () {
    $setting = AttendanceSetting::current();

    expect($setting->workingDays())->toBe([1, 2, 3, 4, 5, 6])
        ->and($setting->start_time)->toBe('08:30')
        ->and($setting->end_time)->toBe('18:30')
        ->and($setting->late_grace_minutes)->toBe(0)
        ->and($setting->scheduleLabel())->toBe('Monday to Saturday, 08:30 to 18:30')
        ->and(AttendanceSetting::count())->toBe(1);
});

test('admin can update schedule and non admin cannot', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();

    $this->actingAs($employee)->get('/admin/attendance/schedule')->assertForbidden();
    $this->actingAs($employee)->put('/admin/attendance/schedule', [
        'working_days' => [1, 2, 3],
        'start_time' => '09:00',
        'end_time' => '17:00',
        'late_grace_minutes' => 5,
    ])->assertForbidden();

    $this->actingAs($admin)->get('/admin/attendance/schedule')
        ->assertOk()
        ->assertSee('Monday to Saturday, 08:30 to 18:30')
        ->assertSee('value="08:30"', false)
        ->assertSee('value="18:30"', false);

    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5],
        'start_time' => '09:00',
        'end_time' => '17:30',
        'late_grace_minutes' => 10,
    ])->assertRedirect('/admin/attendance/schedule');

    $setting = AttendanceSetting::current();
    expect($setting->workingDays())->toBe([1, 2, 3, 4, 5])
        ->and($setting->start_time)->toBe('09:00')
        ->and($setting->end_time)->toBe('17:30')
        ->and($setting->late_grace_minutes)->toBe(10);
});

test('schedule times must be 24-hour and end after start', function () {
    $admin = attendanceAdmin();

    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1],
        'start_time' => '8:30 AM',
        'end_time' => '18:30',
        'late_grace_minutes' => 0,
    ])->assertSessionHasErrors('start_time');

    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1],
        'start_time' => '18:30',
        'end_time' => '08:30',
        'late_grace_minutes' => 0,
    ])->assertSessionHasErrors('end_time');
});

test('late early leave and overtime are calculated from the snapshot', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    // Monday 09:00 shop time, 30 minutes after the 08:30 start.
    $this->travelTo(Carbon::parse('2026-12-21 09:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload())
        ->assertSessionHasNoErrors();

    $record = AttendanceRecord::first();
    expect($record->is_working_day)->toBeTrue()
        ->and($record->expectedStartShopTime()->format('H:i'))->toBe('08:30')
        ->and($record->expectedEndShopTime()->format('H:i'))->toBe('18:30')
        ->and($record->late_minutes)->toBe(30)
        ->and($record->early_arrival_minutes)->toBe(0);

    // Clock out at 18:00, 30 minutes before the expected end.
    $this->travelTo(Carbon::parse('2026-12-21 18:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-out', attendanceInsidePayload());

    expect($record->fresh()->early_leave_minutes)->toBe(30)
        ->and($record->fresh()->overtime_minutes)->toBe(0);

    $other = attendanceEmployee(['name' => 'Employee Two']);
    $this->travelTo(Carbon::parse('2026-12-22 08:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($other)->post('/attendance/clock-in', attendanceInsidePayload());
    $this->travelTo(Carbon::parse('2026-12-22 19:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($other)->post('/attendance/clock-out', attendanceInsidePayload());

    $overtime = AttendanceRecord::where('user_id', $other->id)->first();
    expect($overtime->early_arrival_minutes)->toBe(30)
        ->and($overtime->late_minutes)->toBe(0)
        ->and($overtime->overtime_minutes)->toBe(30)
        ->and($overtime->early_leave_minutes)->toBe(0);
});

test('late grace minutes are applied from the snapshot', function () {
    $employee = attendanceEmployee();
    attendanceLocation();
    AttendanceSetting::current()->update(['late_grace_minutes' => 15]);

    $this->travelTo(Carbon::parse('2026-12-21 08:40', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());

    expect(AttendanceRecord::first()->late_minutes)->toBe(0)
        ->and(AttendanceRecord::first()->late_grace_minutes)->toBe(15);
});

test('sunday clock in is allowed but flagged as non-working day', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    // 2026-12-20 is a Sunday.
    $this->travelTo(Carbon::parse('2026-12-20 10:00', AttendanceRecord::TIMEZONE));

    $this->actingAs($employee)->get('/attendance')
        ->assertOk()
        ->assertSee('Non-working day today')
        ->assertSee('08:30 to 18:30');

    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload())
        ->assertSessionHasNoErrors();

    $record = AttendanceRecord::first();
    expect($record->is_working_day)->toBeFalse()
        ->and($record->expected_start_at)->toBeNull()
        ->and($record->late_minutes)->toBeNull()
        ->and($record->flags)->toContain(AttendanceRecord::FLAG_NON_WORKING_DAY);
});

test('schedule change does not alter an existing record snapshot or correction basis', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 09:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());
    $record = AttendanceRecord::first();
    expect($record->late_minutes)->toBe(30);

    $this->actingAs($admin)->put('/admin/attendance/schedule', [
        'working_days' => [1, 2, 3, 4, 5, 6],
        'start_time' => '09:30',
        'end_time' => '19:30',
        'late_grace_minutes' => 0,
    ]);

    expect($record->fresh()->late_minutes)->toBe(30)
        ->and($record->fresh()->expectedStartShopTime()->format('H:i'))->toBe('08:30')
        ->and($record->fresh()->expectedEndShopTime()->format('H:i'))->toBe('18:30');

    // Correction recalculates against the 08:30 snapshot, not 09:30.
    $this->actingAs($admin)->put("/admin/attendance/records/{$record->id}/correction", [
        'clock_in_date' => '2026-12-21',
        'clock_in_time' => '08:45',
        'clock_out_date' => '2026-12-21',
        'clock_out_time' => '18:30',
        'reason' => 'Wrong clock in time',
    ])->assertSessionHasNoErrors();

    expect($record->fresh()->late_minutes)->toBe(15)
        ->and($record->fresh()->early_leave_minutes)->toBe(0)
        ->and($record->fresh()->overtime_minutes)->toBe(0);
});

test('admin board shows absent and late on a working day and nobody absent on sunday', function () {
    $admin = attendanceAdmin();
    $employee = attendanceEmployee();
    $absent = attendanceEmployee(['name' => 'Employee Two']);
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 09:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($employee)->post('/attendance/clock-in', attendanceInsidePayload());

    $this->actingAs($admin)->get('/admin/attendance')
        ->assertOk()
        ->assertSee('Monday to Saturday, 08:30 to 18:30')
        ->assertSee('Absent / not yet in today')
        ->assertSee('Employee Two')
        ->assertSee('Late 30m');

    $this->actingAs($admin)->get('/admin/attendance?date_from=2026-12-21&date_to=2026-12-21')
        ->assertOk()
        ->assertSee('Absent on 2026-12-21')
        ->assertSee('Employee Two');

    $this->travelTo(Carbon::parse('2026-12-20 10:00', AttendanceRecord::TIMEZONE));
    $this->actingAs($admin)->get('/admin/attendance')
        ->assertOk()
        ->assertSee('Today is a non-working day')
        ->assertDontSee('Absent / not yet in today');
});

test('attendance pages display 24-hour times', function () {
    $employee = attendanceEmployee();
    attendanceLocation();

    $this->travelTo(Carbon::parse('2026-12-21 08:00', AttendanceRecord::TIMEZONE));

    $this->actingAs($employee)->get('/attendance')
        ->assertOk()
        ->assertSee('Working day today')
        ->assertSee('08:30 to 18:30')
        ->assertDontSee('8:30 AM')
        ->assertDontSee('6:30 PM');
});
