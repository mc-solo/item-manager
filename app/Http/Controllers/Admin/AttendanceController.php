<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $today = now(AttendanceRecord::TIMEZONE)->toDateString();
        $setting = AttendanceSetting::current();
        $isWorkingDay = $setting->isWorkingDay(now(AttendanceRecord::TIMEZONE));

        $todayRecords = AttendanceRecord::query()
            ->with('user')
            ->whereDate('attendance_date', $today)
            ->get();

        // Lunch visibility for admin today: who is still out (with
        // live minutes over the allowed length) and who already
        // came back late, by exact minutes.
        $onLunchToday = $todayRecords->filter(fn (AttendanceRecord $record) => $record->isOnLunch())->values();
        $lateBackToday = $todayRecords->filter(fn (AttendanceRecord $record) => $record->isLateBackFromLunch())->values();

        // Employees expected to clock in are the ones holding the
        // use_attendance toggle, whatever their role.
        $expectedUsers = User::query()->orderBy('name')->get()
            ->filter(fn (User $user) => $user->canUseAttendance());

        $absentToday = $isWorkingDay
            ? $expectedUsers->reject(fn (User $user) => $todayRecords->contains('user_id', $user->id))->values()
            : collect();

        $summary = [
            'expected' => $isWorkingDay ? $expectedUsers->count() : 0,
            'clocked_in' => $todayRecords->whereNull('clock_out_at')->pluck('user_id')->unique()->count(),
            'clocked_out' => $todayRecords->whereNotNull('clock_out_at')->pluck('user_id')->unique()->count(),
            'not_yet_in' => $absentToday->count(),
            'late' => $todayRecords->filter(fn (AttendanceRecord $record) => ($record->late_minutes ?? 0) > 0)->count(),
            'on_lunch' => $onLunchToday->count(),
            'lunch_late' => $lateBackToday->count(),
            'flagged' => $todayRecords->filter(fn (AttendanceRecord $record) => $record->hasFlags())->count(),
        ];

        // Absent list for a single filtered date. Past dates use
        // the current schedule as the best available basis, because
        // an absent employee has no record snapshot.
        $absentForDate = null;
        $absentDate = null;
        if (! empty($filters['date_from']) && ($filters['date_from'] ?? null) === ($filters['date_to'] ?? null)) {
            $absentDate = $filters['date_from'];
            $dateRecords = AttendanceRecord::query()->whereDate('attendance_date', $absentDate)->get();
            $absentForDate = $setting->isWorkingDay(\Carbon\Carbon::parse($absentDate))
                ? $expectedUsers->reject(fn (User $user) => $dateRecords->contains('user_id', $user->id))->values()
                : collect();
        }

        $records = $this->filteredQuery($filters)
            ->with(['user', 'location', 'corrections.corrector'])
            ->latest('clock_in_at')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get();
        $locations = AttendanceLocation::query()->orderBy('name')->get();
        $hasActiveLocation = AttendanceLocation::active()->exists();

        return view('admin.attendance.index', compact(
            'records',
            'users',
            'locations',
            'filters',
            'summary',
            'today',
            'hasActiveLocation',
            'setting',
            'isWorkingDay',
            'absentToday',
            'onLunchToday',
            'lateBackToday',
            'absentForDate',
            'absentDate',
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $records = $this->filteredQuery($filters)
            ->with(['user', 'location'])
            ->latest('clock_in_at')
            ->get();

        $filename = 'attendance-'.now(AttendanceRecord::TIMEZONE)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Employee', 'Role', 'Date', 'Working day', 'Expected start', 'Expected end',
                'Location', 'Clock in', 'Clock out',
                'Lunch out', 'Back from lunch', 'Lunch (minutes)', 'Lunch allowed (minutes)',
                'Back from lunch late (minutes)',
                'Gross duration', 'Net worked duration',
                'Late (minutes)', 'Early leave (minutes)', 'Overtime (minutes)',
                'Status', 'Flags',
                'Clock in distance (m)', 'Clock in accuracy (m)',
                'Clock out distance (m)', 'Clock out accuracy (m)',
                'Lunch out distance (m)', 'Lunch out accuracy (m)',
                'Lunch in distance (m)', 'Lunch in accuracy (m)',
            ]);

            foreach ($records as $record) {
                fputcsv($out, [
                    $record->user?->name,
                    $record->user ? User::roleLabel($record->user->role) : null,
                    $record->attendance_date->format('Y-m-d'),
                    $record->is_working_day === null ? null : ($record->is_working_day ? 'Yes' : 'No'),
                    $record->expectedStartShopTime()?->format('H:i'),
                    $record->expectedEndShopTime()?->format('H:i'),
                    $record->location?->name,
                    $record->clockInShopTime()?->format('Y-m-d H:i:s'),
                    $record->clockOutShopTime()?->format('Y-m-d H:i:s'),
                    $record->lunchOutShopTime()?->format('Y-m-d H:i:s'),
                    $record->lunchInShopTime()?->format('Y-m-d H:i:s'),
                    $record->lunch_duration_minutes,
                    $record->lunch_out_at ? $record->lunchAllowedMinutes() : null,
                    $record->lunch_late_minutes,
                    AttendanceRecord::formatMinutes($record->clock_out_at ? $record->grossMinutes() : null),
                    AttendanceRecord::formatMinutes($record->duration_minutes),
                    $record->late_minutes,
                    $record->early_leave_minutes,
                    $record->overtime_minutes,
                    $record->statusLabel()
                        .(($record->late_minutes ?? 0) > 0 ? '; Late '.$record->late_minutes.'m' : '')
                        .($record->isLateBackFromLunch() ? '; Back from lunch '.$record->lunch_late_minutes.'m late' : '')
                        .($record->is_working_day === false ? '; Non-working day' : ''),
                    implode('; ', $record->flagLabels()),
                    $record->clock_in_distance_meters,
                    $record->clock_in_accuracy_meters,
                    $record->clock_out_distance_meters,
                    $record->clock_out_accuracy_meters,
                    $record->lunch_out_distance_meters,
                    $record->lunch_out_accuracy_meters,
                    $record->lunch_in_distance_meters,
                    $record->lunch_in_accuracy_meters,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function correct(Request $request, AttendanceRecord $record): RedirectResponse
    {
        // The route gate already checks manage-attendance; authorize
        // again so a direct request can never slip through.
        Gate::authorize('manage-attendance');

        $validated = $request->validate([
            'clock_in_at' => ['nullable', 'date'],
            'clock_out_at' => ['nullable', 'date'],
            'clock_in_date' => ['nullable', 'date_format:Y-m-d'],
            'clock_in_time' => ['nullable', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'clock_out_date' => ['nullable', 'date_format:Y-m-d'],
            'clock_out_time' => ['nullable', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'lunch_out_at' => ['nullable', 'date'],
            'lunch_in_at' => ['nullable', 'date'],
            'lunch_out_date' => ['nullable', 'date_format:Y-m-d'],
            'lunch_out_time' => ['nullable', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'lunch_in_date' => ['nullable', 'date_format:Y-m-d'],
            'lunch_in_time' => ['nullable', 'regex:/^([01][0-9]|2[0-3]):[0-5][0-9]$/'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'clock_in_time.regex' => 'Clock in time must be 24-hour format, for example 08:30.',
            'clock_out_time.regex' => 'Clock out time must be 24-hour format, for example 18:30.',
            'lunch_out_time.regex' => 'Lunch out time must be 24-hour format, for example 13:00.',
            'lunch_in_time.regex' => 'Lunch return time must be 24-hour format, for example 14:00.',
        ]);

        $clockIn = $validated['clock_in_at']
            ?? (($validated['clock_in_date'] ?? null) && ($validated['clock_in_time'] ?? null)
                ? $validated['clock_in_date'].' '.$validated['clock_in_time']
                : null);

        if ($clockIn === null) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'clock_in_time' => 'Clock in date and 24-hour time are required.',
            ]);
        }

        $clockOut = $validated['clock_out_at']
            ?? (($validated['clock_out_date'] ?? null) && ($validated['clock_out_time'] ?? null)
                ? $validated['clock_out_date'].' '.$validated['clock_out_time']
                : null);

        // Lunch is only corrected when the form sends lunch fields;
        // empty lunch fields clear the lunch break.
        $lunchProvided = $request->hasAny([
            'lunch_out_at', 'lunch_in_at',
            'lunch_out_date', 'lunch_out_time', 'lunch_in_date', 'lunch_in_time',
        ]);

        $lunchOut = $validated['lunch_out_at']
            ?? (($validated['lunch_out_date'] ?? null) && ($validated['lunch_out_time'] ?? null)
                ? $validated['lunch_out_date'].' '.$validated['lunch_out_time']
                : null);
        $lunchIn = $validated['lunch_in_at']
            ?? (($validated['lunch_in_date'] ?? null) && ($validated['lunch_in_time'] ?? null)
                ? $validated['lunch_in_date'].' '.$validated['lunch_in_time']
                : null);

        $this->attendance->correct(
            $record,
            $request->user(),
            $clockIn,
            $clockOut,
            $validated['reason'],
            $lunchOut,
            $lunchIn,
            $lunchProvided,
        );

        return redirect()->back()->with('success', 'Attendance record corrected.');
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(['open', 'closed', 'flagged', 'late', 'on_lunch', 'lunch_late'])],
        ]);
    }

    private function filteredQuery(array $filters): Builder
    {
        return AttendanceRecord::query()
            ->when($filters['user_id'] ?? null, fn (Builder $query, $userId) => $query->where('user_id', $userId))
            ->when($filters['role'] ?? null, fn (Builder $query, $role) => $query->whereHas(
                'user',
                fn (Builder $userQuery) => $userQuery->where('role', $role),
            ))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->whereDate('attendance_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->whereDate('attendance_date', '<=', $date))
            ->when(($filters['status'] ?? null) === 'open', fn (Builder $query) => $query->whereNull('clock_out_at'))
            ->when(($filters['status'] ?? null) === 'closed', fn (Builder $query) => $query->whereNotNull('clock_out_at'))
            ->when(($filters['status'] ?? null) === 'flagged', fn (Builder $query) => $query
                ->whereNotNull('flags')
                ->where('flags', '!=', '[]'))
            ->when(($filters['status'] ?? null) === 'late', fn (Builder $query) => $query
                ->where('late_minutes', '>', 0))
            ->when(($filters['status'] ?? null) === 'on_lunch', fn (Builder $query) => $query
                ->whereNull('clock_out_at')
                ->whereNotNull('lunch_out_at')
                ->whereNull('lunch_in_at'))
            ->when(($filters['status'] ?? null) === 'lunch_late', fn (Builder $query) => $query
                ->where('lunch_late_minutes', '>', 0));
    }
}
