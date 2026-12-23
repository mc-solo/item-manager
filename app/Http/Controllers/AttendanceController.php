<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    /** Own attendance only. There is no way to ask for someone else's. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now(AttendanceRecord::TIMEZONE)->toDateString();

        $openRecord = $user->attendanceRecords()
            ->whereNull('clock_out_at')
            ->latest('clock_in_at')
            ->first();

        $todayRecords = $user->attendanceRecords()
            ->with('location')
            ->whereDate('attendance_date', $today)
            ->latest('clock_in_at')
            ->get();

        $recentRecords = $user->attendanceRecords()
            ->with('location')
            ->latest('clock_in_at')
            ->limit(14)
            ->get();

        $locations = AttendanceLocation::active()->orderBy('name')->get();
        $setting = AttendanceSetting::current();
        $isWorkingDay = $setting->isWorkingDay(now(AttendanceRecord::TIMEZONE));

        return view('attendance.index', compact(
            'openRecord',
            'todayRecords',
            'recentRecords',
            'locations',
            'today',
            'setting',
            'isWorkingDay',
        ));
    }

    public function clockIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $record = $this->attendance->clockIn(
            $request->user(),
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null,
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()->route('attendance.index')
            ->with('success', 'Clocked in at '.$record->clockInShopTime()->format('H:i').'.');
    }

    public function clockOut(Request $request): RedirectResponse
    {
        // Location is optional on clock out. Missing or outside
        // evidence is flagged, never a reason to trap the employee.
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $record = $this->attendance->clockOut(
            $request->user(),
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null,
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()->route('attendance.index')
            ->with('success', 'Clocked out at '.$record->clockOutShopTime()->format('H:i')
                .'. Worked '.AttendanceRecord::formatMinutes($record->duration_minutes).'.');
    }

    public function lunchOut(Request $request): RedirectResponse
    {
        // Location is optional on lunch out, like clock out.
        // Missing or outside evidence is flagged, never blocking.
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $record = $this->attendance->lunchOut(
            $request->user(),
            isset($validated['latitude']) ? (float) $validated['latitude'] : null,
            isset($validated['longitude']) ? (float) $validated['longitude'] : null,
            isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null,
            $request->ip(),
            $request->userAgent(),
        );

        return redirect()->route('attendance.index')
            ->with('success', 'Lunch started at '.$record->lunchOutShopTime()->format('H:i')
                .'. Be back by '.$record->expectedLunchReturnShopTime()->format('H:i')
                .' ('.$record->lunchAllowedMinutes().' minutes).');
    }

    public function lunchIn(Request $request): RedirectResponse
    {
        // Returning from lunch must be inside the geofence, like
        // clock in, so the return time is proven at the workplace.
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $record = $this->attendance->lunchIn(
            $request->user(),
            (float) $validated['latitude'],
            (float) $validated['longitude'],
            isset($validated['accuracy_meters']) ? (float) $validated['accuracy_meters'] : null,
            $request->ip(),
            $request->userAgent(),
        );

        $message = 'Back from lunch at '.$record->lunchInShopTime()->format('H:i')
            .'. Lunch was '.AttendanceRecord::formatMinutes($record->lunch_duration_minutes).'.';

        if ($record->isLateBackFromLunch()) {
            $message .= ' That is '.$record->lunch_late_minutes.'m over the allowed '
                .$record->lunchAllowedMinutes().' minutes, and admin can see it.';
        }

        return redirect()->route('attendance.index')->with('success', $message);
    }
}
