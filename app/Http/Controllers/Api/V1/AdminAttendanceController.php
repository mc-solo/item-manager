<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesAttendanceApi;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AttendanceEventResource;
use App\Http\Resources\Api\V1\AttendanceLocationResource;
use App\Http\Resources\Api\V1\AttendanceScheduleResource;
use App\Models\AttendanceEvent;
use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Admin attendance API, mirroring the web admin attendance pages.
 *
 * Permissions: the report and events need view_all_attendance.
 * Locations and schedule can be read with view_all_attendance or
 * manage_attendance, and written only with manage_attendance.
 * Corrections need manage_attendance. CSV export stays web-only.
 *
 * Every write logs the same AttendanceEvent rows as the web, and
 * corrections go through AttendanceService.
 */
class AdminAttendanceController extends Controller
{
    use HandlesAttendanceApi;

    public function __construct(private readonly AttendanceService $attendance) {}

    /**
     * Summary for today plus filtered records.
     *
     * Filters: employee_id (user_id alias), role, date_from,
     * date_to, status (open, closed, clocked_in, clocked_out,
     * flagged, late), flagged, per_page, page. The pagination
     * meta describes the records list.
     */
    public function index(Request $request): JsonResponse
    {
        $this->requireViewAll($request);

        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in($this->attendanceStatusValues())],
            'flagged' => ['nullable', Rule::in([true, false, 1, 0, '1', '0', 'true', 'false'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $employeeId = $filters['employee_id'] ?? $filters['user_id'] ?? null;
        $shopNow = now(AttendanceRecord::TIMEZONE);
        $today = $shopNow->toDateString();
        $setting = AttendanceSetting::current();
        $isWorkingDay = $setting->isWorkingDay($shopNow);

        $todayRecords = AttendanceRecord::query()
            ->with('user')
            ->whereDate('attendance_date', $today)
            ->get();

        // Employees expected to clock in are the ones holding the
        // use_attendance toggle, whatever their role. Same basis
        // as the web report summary.
        $expectedUsers = User::query()->orderBy('name')->get()
            ->filter(fn (User $user) => $user->canUseAttendance());

        $absentToday = $isWorkingDay
            ? $expectedUsers->reject(fn (User $user) => $todayRecords->contains('user_id', $user->id))->values()
            : collect();

        $summary = [
            'date' => $today,
            'timezone' => AttendanceRecord::TIMEZONE,
            'is_working_day' => $isWorkingDay,
            'expected' => $isWorkingDay ? $expectedUsers->count() : 0,
            'clocked_in' => $todayRecords->whereNull('clock_out_at')->pluck('user_id')->unique()->count(),
            'clocked_out' => $todayRecords->whereNotNull('clock_out_at')->pluck('user_id')->unique()->count(),
            'not_yet_in' => $absentToday->count(),
            'late' => $todayRecords->filter(fn (AttendanceRecord $record) => ($record->late_minutes ?? 0) > 0)->count(),
            'flagged' => $todayRecords->filter(fn (AttendanceRecord $record) => $record->hasFlags())->count(),
            'on_lunch' => $todayRecords->filter(fn (AttendanceRecord $record) => $record->isOnLunch())->count(),
            'lunch_late' => $todayRecords->filter(fn (AttendanceRecord $record) => $record->isLateBackFromLunch())->count(),
            // Who is still on lunch, with live minutes over the
            // allowed length, and who came back late today.
            'on_lunch_now' => $todayRecords
                ->filter(fn (AttendanceRecord $record) => $record->isOnLunch())
                ->map(fn (AttendanceRecord $record) => [
                    'employee' => $this->attendanceEmployeeSummary($record->user),
                    'record_id' => $record->id,
                    'lunch_out_local_time' => $record->lunchOutShopTime()?->format('H:i'),
                    'expected_lunch_return_local_time' => $record->expectedLunchReturnShopTime()?->format('H:i'),
                    'lunch_allowed_minutes' => $record->lunchAllowedMinutes(),
                    'lunch_minutes_so_far' => $record->lunchMinutesSoFar(),
                    'lunch_overdue_minutes' => $record->lunchOverdueMinutes(),
                ])->values()->all(),
            'late_back_from_lunch_today' => $todayRecords
                ->filter(fn (AttendanceRecord $record) => $record->isLateBackFromLunch())
                ->map(fn (AttendanceRecord $record) => [
                    'employee' => $this->attendanceEmployeeSummary($record->user),
                    'record_id' => $record->id,
                    'lunch_out_local_time' => $record->lunchOutShopTime()?->format('H:i'),
                    'lunch_in_local_time' => $record->lunchInShopTime()?->format('H:i'),
                    'lunch_duration_minutes' => $record->lunch_duration_minutes,
                    'lunch_allowed_minutes' => $record->lunchAllowedMinutes(),
                    'lunch_late_minutes' => $record->lunch_late_minutes,
                ])->values()->all(),
            'absent' => $absentToday
                ->map(fn (User $user) => $this->attendanceEmployeeSummary($user))
                ->values()
                ->all(),
        ];

        // Absent list for a single filtered date, like the web.
        $absentForDate = null;
        if (! empty($filters['date_from']) && ($filters['date_from'] ?? null) === ($filters['date_to'] ?? null)) {
            $absentDate = $filters['date_from'];
            $dateRecords = AttendanceRecord::query()->whereDate('attendance_date', $absentDate)->get();
            $absent = $setting->isWorkingDay(Carbon::parse($absentDate))
                ? $expectedUsers->reject(fn (User $user) => $dateRecords->contains('user_id', $user->id))->values()
                : collect();

            $absentForDate = [
                'date' => $absentDate,
                'employees' => $absent
                    ->map(fn (User $user) => $this->attendanceEmployeeSummary($user))
                    ->values()
                    ->all(),
            ];
        }

        $records = $this->applyAttendanceRecordFilters(
            AttendanceRecord::query()
                ->with(['user', 'location', 'corrections.corrector'])
                ->when($employeeId, fn (Builder $query, $id) => $query->where('user_id', $id))
                ->when($filters['role'] ?? null, fn (Builder $query, $role) => $query->whereHas(
                    'user',
                    fn (Builder $userQuery) => $userQuery->where('role', $role),
                )),
            $filters,
        )
            ->latest('clock_in_at')
            ->latest('id')
            ->paginate($this->attendancePerPage($request, 25));

        return response()->json([
            'data' => [
                'summary' => $summary,
                'absent_for_date' => $absentForDate,
                'schedule' => (new AttendanceScheduleResource($setting))->toArray($request),
                'has_active_location' => AttendanceLocation::active()->exists(),
                'records' => $this->attendanceRecordList($records, $request, adminEvidence: true),
            ],
            'meta' => $this->attendancePaginationMeta($records),
        ]);
    }

    /**
     * Audit events, including blocked attempts and evidence.
     *
     * Filters: employee_id (user_id alias), actor_id, event_type,
     * result (success, blocked, flagged), date_from, date_to
     * (shop dates), per_page, page.
     */
    public function events(Request $request): JsonResponse
    {
        $this->requireViewAll($request);

        $filters = $request->validate([
            'employee_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'actor_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'event_type' => ['nullable', Rule::in(array_keys(AttendanceEvent::TYPE_LABELS))],
            'result' => ['nullable', Rule::in([
                AttendanceEvent::RESULT_SUCCESS,
                AttendanceEvent::RESULT_BLOCKED,
                AttendanceEvent::RESULT_FLAGGED,
            ])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $employeeId = $filters['employee_id'] ?? $filters['user_id'] ?? null;

        // Event timestamps are stored in UTC; a shop date filter
        // covers that whole shop day.
        $fromUtc = ! empty($filters['date_from'])
            ? Carbon::parse($filters['date_from'], AttendanceRecord::TIMEZONE)->startOfDay()->utc()
            : null;
        $toUtc = ! empty($filters['date_to'])
            ? Carbon::parse($filters['date_to'], AttendanceRecord::TIMEZONE)->endOfDay()->utc()
            : null;

        $events = AttendanceEvent::query()
            ->with(['user', 'actor', 'location'])
            ->when($employeeId, fn (Builder $query, $id) => $query->where('user_id', $id))
            ->when($filters['actor_id'] ?? null, fn (Builder $query, $id) => $query->where('actor_id', $id))
            ->when($filters['event_type'] ?? null, fn (Builder $query, $type) => $query->where('event_type', $type))
            ->when($filters['result'] ?? null, fn (Builder $query, $result) => $query->where('result', $result))
            ->when($fromUtc, fn (Builder $query, $from) => $query->where('created_at', '>=', $from))
            ->when($toUtc, fn (Builder $query, $to) => $query->where('created_at', '<=', $to))
            ->latest()
            ->latest('id')
            ->paginate($this->attendancePerPage($request, 50));

        return response()->json([
            'data' => $events->getCollection()
                ->map(fn (AttendanceEvent $event) => (new AttendanceEventResource($event))->toArray($request))
                ->values()
                ->all(),
            'meta' => $this->attendancePaginationMeta($events),
        ]);
    }

    /** All locations, active first. Readable with view_all or manage. */
    public function locations(Request $request): JsonResponse
    {
        $this->requireViewAllOrManage($request);

        $locations = AttendanceLocation::query()
            ->withCount('records')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return response()->json([
            'data' => $locations
                ->map(fn (AttendanceLocation $location) => (new AttendanceLocationResource($location))->toArray($request))
                ->values()
                ->all(),
        ]);
    }

    /**
     * Add a location. radius_meters defaults to 50 and is_active
     * defaults to true when omitted.
     */
    public function storeLocation(Request $request): JsonResponse
    {
        $this->requireManage($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $location = AttendanceLocation::create([
            'name' => $validated['name'],
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'radius_meters' => $validated['radius_meters'] ?? 50,
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => $request->user()->id,
        ]);

        AttendanceEvent::log([
            'actor_id' => $request->user()->id,
            'attendance_location_id' => $location->id,
            'event_type' => AttendanceEvent::TYPE_LOCATION_CREATED,
            'result' => AttendanceEvent::RESULT_SUCCESS,
            'reason' => $location->name.', radius '.$location->radius_meters.'m',
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Attendance location added.',
            'data' => (new AttendanceLocationResource($location))->toArray($request),
        ], 201);
    }

    /**
     * Update a location. PUT and PATCH both accept a partial body,
     * so sending only is_active activates or deactivates it.
     */
    public function updateLocation(Request $request, AttendanceLocation $location): JsonResponse
    {
        $this->requireManage($request);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['sometimes', 'required', 'integer', 'min:10', 'max:5000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages([
                'location' => 'Send at least one field to update.',
            ]);
        }

        $location->update($validated);

        AttendanceEvent::log([
            'actor_id' => $request->user()->id,
            'attendance_location_id' => $location->id,
            'event_type' => AttendanceEvent::TYPE_LOCATION_UPDATED,
            'result' => AttendanceEvent::RESULT_SUCCESS,
            'reason' => $location->name.', radius '.$location->radius_meters.'m, '
                .($location->is_active ? 'active' : 'inactive'),
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'message' => 'Attendance location updated.',
            'data' => (new AttendanceLocationResource($location->fresh()))->toArray($request),
        ]);
    }

    /** Current schedule. Readable with view_all or manage. */
    public function schedule(Request $request): JsonResponse
    {
        $this->requireViewAllOrManage($request);

        return response()->json([
            'data' => (new AttendanceScheduleResource(AttendanceSetting::current()))->toArray($request),
        ]);
    }

    /**
     * Replace the schedule. working_days uses ISO day numbers
     * (1 Monday to 7 Sunday); times are 24-hour HH:MM shop times.
     * Existing records keep their schedule snapshot.
     */
    public function updateSchedule(Request $request): JsonResponse
    {
        $this->requireManage($request);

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
                ?? AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES,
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

        return response()->json([
            'message' => 'Attendance schedule updated. Existing records keep their original schedule snapshot.',
            'data' => (new AttendanceScheduleResource($setting->fresh()))->toArray($request),
        ]);
    }

    /**
     * Correct a record, with a required reason and an audit row.
     *
     * clock_in_at is required; clock_out_at may be omitted or null
     * to leave the record open. Each time may be ISO 8601 with an
     * offset (for example 2026-12-21T05:30:00Z) or a naive local
     * datetime (2026-12-21 08:30 or 2026-12-21T08:30), which is
     * read as shop timezone wall time. Late and worked minutes
     * are recalculated against the record schedule snapshot.
     */
    public function correct(Request $request, AttendanceRecord $record): JsonResponse
    {
        $this->requireManage($request);

        $validated = $request->validate([
            'clock_in_at' => ['required', 'date'],
            'clock_out_at' => ['nullable', 'date'],
            'lunch_out_at' => ['nullable', 'date'],
            'lunch_in_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        // Lunch is only corrected when a lunch field is sent;
        // explicit nulls clear the lunch break.
        $lunchProvided = $request->hasAny(['lunch_out_at', 'lunch_in_at']);

        $corrected = $this->attendance->correct(
            $record,
            $request->user(),
            $validated['clock_in_at'],
            $validated['clock_out_at'] ?? null,
            $validated['reason'],
            $validated['lunch_out_at'] ?? null,
            $validated['lunch_in_at'] ?? null,
            $lunchProvided,
        );

        $corrected->load(['user', 'location', 'corrections.corrector']);

        return response()->json([
            'message' => 'Attendance record corrected.',
            'data' => $this->attendanceRecordPayload($corrected, $request, adminEvidence: true),
        ]);
    }

    private function requireViewAll(Request $request): void
    {
        $this->requireAttendancePermission(
            $request,
            User::PERMISSION_VIEW_ALL_ATTENDANCE,
            'You do not have permission to view all attendance.',
        );
    }

    private function requireManage(Request $request): void
    {
        $this->requireAttendancePermission(
            $request,
            User::PERMISSION_MANAGE_ATTENDANCE,
            'You do not have permission to manage attendance.',
        );
    }

    private function requireViewAllOrManage(Request $request): void
    {
        $user = $request->user();

        if (! $user?->hasPermission(User::PERMISSION_VIEW_ALL_ATTENDANCE)
            && ! $user?->hasPermission(User::PERMISSION_MANAGE_ATTENDANCE)) {
            abort(403, 'You do not have permission to view attendance settings.');
        }
    }
}
