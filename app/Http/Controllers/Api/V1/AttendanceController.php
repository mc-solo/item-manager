<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\HandlesAttendanceApi;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\AttendanceLocationResource;
use App\Http\Resources\Api\V1\AttendanceScheduleResource;
use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\GeofenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Own attendance for the API, mirroring the web attendance page,
 * including lunch out/in.
 *
 * Clock in and out go through AttendanceService, the same service
 * the web uses, so geofence, duplicate, flag and event-log rules
 * are identical. Employee responses never include IP or user agent.
 */
class AttendanceController extends Controller
{
    use HandlesAttendanceApi;

    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly GeofenceService $geofence,
    ) {}

    /**
     * Today status, schedule, active locations and own history.
     *
     * History filters: date_from, date_to (shop dates), status
     * (open, closed, clocked_in, clocked_out, flagged, late),
     * flagged, per_page, page. The pagination meta describes the
     * history list.
     */
    public function index(Request $request): JsonResponse
    {
        $this->requireUseAttendance($request);

        $filters = $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in($this->attendanceStatusValues())],
            'flagged' => ['nullable', Rule::in([true, false, 1, 0, '1', '0', 'true', 'false'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();
        $shopNow = now(AttendanceRecord::TIMEZONE);
        $today = $shopNow->toDateString();
        $setting = AttendanceSetting::current();

        $openRecord = $user->attendanceRecords()
            ->with(['user', 'location'])
            ->whereNull('clock_out_at')
            ->latest('clock_in_at')
            ->first();

        $todayRecords = $user->attendanceRecords()
            ->with(['user', 'location'])
            ->whereDate('attendance_date', $today)
            ->latest('clock_in_at')
            ->get();

        $history = $this->applyAttendanceRecordFilters(
            $user->attendanceRecords()->with(['user', 'location']),
            $filters,
        )
            ->latest('clock_in_at')
            ->latest('id')
            ->paginate($this->attendancePerPage($request, 20));

        $todayStatus = $openRecord
            ? ($openRecord->isOnLunch() ? 'on_lunch' : 'clocked_in')
            : ($todayRecords->isNotEmpty() ? 'clocked_out' : 'not_clocked_in');

        return response()->json([
            'data' => [
                'today' => [
                    'date' => $today,
                    'timezone' => AttendanceRecord::TIMEZONE,
                    'is_working_day' => $setting->isWorkingDay($shopNow),
                    'status' => $todayStatus,
                    'open_record' => $openRecord
                        ? $this->attendanceRecordPayload($openRecord, $request)
                        : null,
                    'records' => $todayRecords
                        ->map(fn (AttendanceRecord $record) => $this->attendanceRecordPayload($record, $request))
                        ->values()
                        ->all(),
                ],
                'schedule' => (new AttendanceScheduleResource($setting))->toArray($request),
                'locations' => AttendanceLocation::active()
                    ->orderBy('name')
                    ->get()
                    ->map(fn (AttendanceLocation $location) => (new AttendanceLocationResource($location))->toArray($request))
                    ->values()
                    ->all(),
                'history' => $this->attendanceRecordList($history, $request),
            ],
            'meta' => $this->attendancePaginationMeta($history),
        ]);
    }

    /**
     * Clock in. Body: latitude, longitude, accuracy (nullable;
     * accuracy_meters is accepted as an alias, matching the web).
     * The server geofence check is authoritative.
     */
    public function clockIn(Request $request): JsonResponse
    {
        $this->requireUseAttendance($request);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = $this->accuracy($validated);

        try {
            $record = $this->attendance->clockIn(
                $request->user(),
                $latitude,
                $longitude,
                $accuracy,
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $exception) {
            return $this->clockInError($request, $exception, $latitude, $longitude, $accuracy);
        }

        $record->load(['user', 'location']);

        return response()->json([
            'message' => 'Clocked in at '.$record->clockInShopTime()->format('H:i').'.',
            'data' => $this->attendanceRecordPayload($record, $request),
        ], 201);
    }

    /**
     * Clock out. Location evidence is optional, exactly like the
     * web: latitude, longitude and accuracy may all be omitted or
     * null, and missing or outside evidence is flagged for admin
     * review instead of blocking the clock out.
     */
    public function clockOut(Request $request): JsonResponse
    {
        $this->requireUseAttendance($request);

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $latitude = isset($validated['latitude']) ? (float) $validated['latitude'] : null;
        $longitude = isset($validated['longitude']) ? (float) $validated['longitude'] : null;

        try {
            $record = $this->attendance->clockOut(
                $request->user(),
                $latitude,
                $longitude,
                $this->accuracy($validated),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            $open = $request->user()->attendanceRecords()->whereNull('clock_out_at')->first();

            return response()->json([
                'message' => $message,
                'code' => $open?->isOnLunch() ? 'on_lunch' : 'not_clocked_in',
                'errors' => $exception->errors(),
            ], 422);
        }

        $record->load(['user', 'location']);

        return response()->json([
            'message' => 'Clocked out at '.$record->clockOutShopTime()->format('H:i')
                .'. Worked '.AttendanceRecord::formatMinutes($record->duration_minutes).'.',
            'data' => $this->attendanceRecordPayload($record, $request),
        ]);
    }


    /**
     * Start lunch. Location evidence is optional, exactly like
     * clock out: missing or outside evidence is flagged for admin
     * review instead of blocking.
     */
    public function lunchOut(Request $request): JsonResponse
    {
        $this->requireUseAttendance($request);

        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        try {
            $record = $this->attendance->lunchOut(
                $request->user(),
                isset($validated['latitude']) ? (float) $validated['latitude'] : null,
                isset($validated['longitude']) ? (float) $validated['longitude'] : null,
                $this->accuracy($validated),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $exception) {
            return $this->lunchError($request, $exception);
        }

        $record->load(['user', 'location']);

        return response()->json([
            'message' => 'Lunch started at '.$record->lunchOutShopTime()->format('H:i')
                .'. Be back by '.$record->expectedLunchReturnShopTime()->format('H:i')
                .' ('.$record->lunchAllowedMinutes().' minutes).',
            'data' => $this->attendanceRecordPayload($record, $request),
        ]);
    }

    /**
     * Clock back in from lunch. Location is required and must be
     * inside an approved geofence, exactly like clock in. Over
     * the allowed lunch length, lunch_late_minutes carries the
     * exact minutes late for admin.
     */
    public function lunchIn(Request $request): JsonResponse
    {
        $this->requireUseAttendance($request);

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'accuracy_meters' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $latitude = (float) $validated['latitude'];
        $longitude = (float) $validated['longitude'];
        $accuracy = $this->accuracy($validated);

        try {
            $record = $this->attendance->lunchIn(
                $request->user(),
                $latitude,
                $longitude,
                $accuracy,
                $request->ip(),
                $request->userAgent(),
            );
        } catch (ValidationException $exception) {
            return $this->lunchError($request, $exception, $latitude, $longitude, $accuracy);
        }

        $record->load(['user', 'location']);

        $message = 'Back from lunch at '.$record->lunchInShopTime()->format('H:i')
            .'. Lunch was '.AttendanceRecord::formatMinutes($record->lunch_duration_minutes).'.';

        if ($record->isLateBackFromLunch()) {
            $message .= ' That is '.$record->lunch_late_minutes.'m over the allowed '
                .$record->lunchAllowedMinutes().' minutes.';
        }

        return response()->json([
            'message' => $message,
            'data' => $this->attendanceRecordPayload($record, $request),
        ]);
    }

    private function lunchError(Request $request, ValidationException $exception, ?float $latitude = null, ?float $longitude = null, ?float $accuracy = null): JsonResponse
    {
        $message = collect($exception->errors())->flatten()->first();
        $extra = [];
        $open = $request->user()->attendanceRecords()->whereNull('clock_out_at')->first();

        if (! $open) {
            $code = 'not_clocked_in';
        } elseif ($open->isOnLunch() && str_contains($message, 'already on lunch')) {
            $code = 'already_on_lunch';
        } elseif ($open->lunch_out_at !== null && $open->lunch_in_at !== null) {
            $code = 'lunch_already_taken';
        } elseif (! $open->isOnLunch()) {
            $code = 'not_on_lunch';
        } elseif (AttendanceLocation::active()->doesntExist()) {
            $code = 'no_active_location';
        } else {
            $evaluation = ($latitude !== null && $longitude !== null)
                ? $this->geofence->evaluate(AttendanceLocation::active()->get(), $latitude, $longitude, $accuracy)
                : null;

            if ($evaluation !== null && ! $evaluation['inside']) {
                $code = 'outside_geofence';
                $extra = [
                    'distance_meters' => $evaluation['distance_meters'],
                    'radius_meters' => (int) $evaluation['location']->radius_meters,
                    'accuracy_meters' => $accuracy,
                    'location' => [
                        'id' => $evaluation['location']->id,
                        'name' => $evaluation['location']->name,
                        'radius_meters' => (int) $evaluation['location']->radius_meters,
                    ],
                ];
            } else {
                $code = 'validation_error';
            }
        }

        return response()->json([
            'message' => $message,
            'code' => $code,
            'errors' => $exception->errors(),
            ...$extra,
        ], 422);
    }

    private function requireUseAttendance(Request $request): void
    {
        $this->requireAttendancePermission(
            $request,
            User::PERMISSION_USE_ATTENDANCE,
            'You do not have permission to use attendance.',
        );
    }

    private function accuracy(array $validated): ?float
    {
        $accuracy = $validated['accuracy'] ?? $validated['accuracy_meters'] ?? null;

        return $accuracy === null ? null : (float) $accuracy;
    }

    /**
     * The service throws the same ValidationException the web turns
     * into a session error. Here it becomes a 422 JSON body with a
     * stable code, plus distance and radius when the position is
     * outside every active geofence. The checks run in the same
     * order as the service: open record, active location, geofence.
     */
    private function clockInError(Request $request, ValidationException $exception, float $latitude, float $longitude, ?float $accuracy): JsonResponse
    {
        $message = collect($exception->errors())->flatten()->first();
        $extra = [];

        $open = $request->user()->attendanceRecords()->whereNull('clock_out_at')->exists();
        $locations = AttendanceLocation::active()->get();

        if ($open) {
            $code = 'already_clocked_in';
        } elseif ($locations->isEmpty()) {
            $code = 'no_active_location';
        } else {
            $evaluation = $this->geofence->evaluate($locations, $latitude, $longitude, $accuracy);

            if ($evaluation !== null && ! $evaluation['inside']) {
                $code = 'outside_geofence';
                $extra = [
                    'distance_meters' => $evaluation['distance_meters'],
                    'radius_meters' => (int) $evaluation['location']->radius_meters,
                    'accuracy_meters' => $accuracy,
                    'location' => [
                        'id' => $evaluation['location']->id,
                        'name' => $evaluation['location']->name,
                        'radius_meters' => (int) $evaluation['location']->radius_meters,
                    ],
                ];
            } else {
                $code = 'validation_error';
            }
        }

        return response()->json([
            'message' => $message,
            'code' => $code,
            'errors' => $exception->errors(),
            ...$extra,
        ], 422);
    }
}
