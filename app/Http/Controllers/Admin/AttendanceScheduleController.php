<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\AttendanceSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceScheduleController extends Controller
{
    public function index(): View
    {
        $setting = AttendanceSetting::current();

        return view('admin.attendance.schedule', compact('setting'));
    }

    public function update(Request $request): RedirectResponse
    {
        // Times are 24-hour text inputs, so the format never depends
        // on the browser locale.
        $validated = $request->validate([
            'working_days' => ['required', 'array', 'min:1'],
            'working_days.*' => ['integer', Rule::in(array_keys(AttendanceSetting::DAY_LABELS))],
            'start_time' => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'end_time' => ['required', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'late_grace_minutes' => ['required', 'integer', 'min:0', 'max:240'],
            'lunch_allowed_minutes' => ['sometimes', 'integer', 'min:1', 'max:480'],
        ], [
            'start_time.regex' => 'Start time must be 24-hour format, for example 08:30.',
            'end_time.regex' => 'End time must be 24-hour format, for example 18:30.',
        ]);

        if ($validated['end_time'] <= $validated['start_time']) {
            throw ValidationException::withMessages([
                'end_time' => 'End time must be after start time.',
            ]);
        }

        $days = array_values(array_unique(array_map('intval', $validated['working_days'])));
        sort($days);

        $setting = AttendanceSetting::current();
        $setting->update([
            'working_days' => $days,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'late_grace_minutes' => $validated['late_grace_minutes'],
            'lunch_allowed_minutes' => $validated['lunch_allowed_minutes']
                ?? $setting->lunch_allowed_minutes
                ?? \App\Models\AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES,
            'updated_by' => $request->user()->id,
        ]);

        AttendanceEvent::log([
            'actor_id' => $request->user()->id,
            'event_type' => AttendanceEvent::TYPE_SCHEDULE_UPDATED,
            'result' => AttendanceEvent::RESULT_SUCCESS,
            'reason' => $setting->fresh()->scheduleLabel().', late grace '
                .$setting->fresh()->late_grace_minutes.' minutes, lunch allowed '
                .$setting->fresh()->lunch_allowed_minutes.' minutes',
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('admin.attendance.schedule.index')
            ->with('success', 'Attendance schedule updated. Existing records keep their original schedule snapshot.');
    }
}
