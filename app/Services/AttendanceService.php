<?php

namespace App\Services;

use App\Models\AttendanceLocation;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Clock in, lunch out/in, clock out and admin corrections.
 *
 * Server time is the only time recorded. Timestamps are stored in
 * UTC like the rest of the app; the attendance day and all display
 * times use the shop timezone. One lunch break per record, allowed
 * length snapshotted at clock in (default 60 minutes); returning
 * after that is recorded as late back from lunch by exact minutes
 * for admin. Salary rules are intentionally not here yet.
 */
class AttendanceService
{
    public function __construct(private readonly GeofenceService $geofence) {}

    /**
     * @throws ValidationException when there is no active location,
     *                             the employee is already clocked in, or the position
     *                             is outside every active geofence.
     */
    public function clockIn(User $user, float $latitude, float $longitude, ?float $accuracyMeters, ?string $ip, ?string $userAgent): AttendanceRecord
    {
        try {
            return DB::transaction(function () use ($user, $latitude, $longitude, $accuracyMeters, $ip, $userAgent) {
            // Lock the user row so two clock in requests at the same
            // moment cannot both pass the open-record check on
            // MySQL. On sqlite the transaction itself serializes.
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $open = AttendanceRecord::query()
                ->where('user_id', $user->id)
                ->whereNull('clock_out_at')
                ->lockForUpdate()
                ->first();

            if ($open) {
                throw ValidationException::withMessages([
                    'latitude' => 'You are already clocked in since '
                        .$open->clockInShopTime()->format('H:i').'. Clock out first.',
                ]);
            }

            $locations = AttendanceLocation::active()->get();

            if ($locations->isEmpty()) {
                throw ValidationException::withMessages([
                    'latitude' => 'No attendance location is set up yet. Please contact admin.',
                ]);
            }

            $evaluation = $this->geofence->evaluate($locations, $latitude, $longitude, $accuracyMeters);

            if (! $evaluation['inside']) {
                throw ValidationException::withMessages([
                    'latitude' => 'You are about '.round($evaluation['distance_meters']).'m from '
                        .$evaluation['location']->name.'. Clock in is only allowed within '
                        .$evaluation['location']->radius_meters.'m of an approved location.',
                ]);
            }

            $now = now();
            $flags = $this->flagsFor($user, $latitude, $longitude, $accuracyMeters, $userAgent);
            $shopNow = $now->copy()->setTimezone(AttendanceRecord::TIMEZONE);
            $setting = AttendanceSetting::current();
            $isWorkingDay = $setting->isWorkingDay($shopNow);
            $expected = $setting->expectedTimesFor($shopNow);

            if (! $isWorkingDay) {
                $flags[] = AttendanceRecord::FLAG_NON_WORKING_DAY;
            }

            $record = AttendanceRecord::create([
                'user_id' => $user->id,
                'attendance_location_id' => $evaluation['location']->id,
                'attendance_date' => $shopNow->toDateString(),
                'is_working_day' => $isWorkingDay,
                'expected_start_at' => $expected['start'],
                'expected_end_at' => $expected['end'],
                'late_grace_minutes' => $setting->late_grace_minutes,
                'lunch_allowed_minutes' => $setting->lunch_allowed_minutes
                    ?? AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES,
                ...$this->startCalculations($now, $expected['start'], $setting->late_grace_minutes),
                'clock_in_at' => $now,
                'clock_in_latitude' => $latitude,
                'clock_in_longitude' => $longitude,
                'clock_in_accuracy_meters' => $accuracyMeters,
                'clock_in_distance_meters' => $evaluation['distance_meters'],
                'clock_in_ip' => $ip,
                'clock_in_user_agent' => $userAgent,
                'flags' => $flags ?: null,
            ]);

            AttendanceEvent::log([
                'user_id' => $user->id,
                'actor_id' => $user->id,
                'attendance_record_id' => $record->id,
                'attendance_location_id' => $evaluation['location']->id,
                'event_type' => AttendanceEvent::TYPE_CLOCK_IN,
                'result' => $flags ? AttendanceEvent::RESULT_FLAGGED : AttendanceEvent::RESULT_SUCCESS,
                'reason' => $flags
                    ? collect($flags)->map(fn (string $flag) => AttendanceRecord::FLAG_LABELS[$flag] ?? $flag)->implode('; ')
                    : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $accuracyMeters,
                'distance_meters' => $evaluation['distance_meters'],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'metadata' => ['late_minutes' => $record->late_minutes],
            ]);

            return $record;
            });
        } catch (ValidationException $exception) {
            // Blocked attempts are logged after the transaction
            // rolls back, so the audit row itself is never lost.
            $evaluation = $this->geofence->evaluate(
                AttendanceLocation::active()->get(),
                $latitude,
                $longitude,
                $accuracyMeters,
            );

            AttendanceEvent::log([
                'user_id' => $user->id,
                'actor_id' => $user->id,
                'attendance_location_id' => $evaluation['location']->id ?? null,
                'event_type' => AttendanceEvent::TYPE_CLOCK_IN,
                'result' => AttendanceEvent::RESULT_BLOCKED,
                'reason' => collect($exception->errors())->flatten()->first(),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $accuracyMeters,
                'distance_meters' => $evaluation['distance_meters'] ?? null,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            throw $exception;
        }
    }

    /**
     * Clock out is never blocked by location, so an employee is not
     * trapped if they forgot or GPS fails. Outside or missing
     * location evidence is flagged for admin review instead.
     *
     * @throws ValidationException when there is no open record.
     */
    public function clockOut(User $user, ?float $latitude, ?float $longitude, ?float $accuracyMeters, ?string $ip, ?string $userAgent): AttendanceRecord
    {
        try {
            return DB::transaction(function () use ($user, $latitude, $longitude, $accuracyMeters, $ip, $userAgent) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $record = AttendanceRecord::query()
                ->where('user_id', $user->id)
                ->whereNull('clock_out_at')
                ->lockForUpdate()
                ->first();

            if (! $record) {
                throw ValidationException::withMessages([
                    'latitude' => 'You are not clocked in, so there is nothing to clock out.',
                ]);
            }

            if ($record->isOnLunch()) {
                throw ValidationException::withMessages([
                    'latitude' => 'You are on lunch since '
                        .$record->lunchOutShopTime()->format('H:i')
                        .'. Clock back in from lunch first, then clock out.',
                ]);
            }

            $now = now();
            $flags = $record->flags ?? [];
            $distance = null;

            if ($latitude === null || $longitude === null) {
                $flags[] = AttendanceRecord::FLAG_MISSING_CLOCK_OUT_LOCATION;
            } else {
                $evaluation = $this->geofence->evaluate(
                    AttendanceLocation::active()->get(),
                    $latitude,
                    $longitude,
                    $accuracyMeters,
                );

                if ($evaluation !== null) {
                    $distance = $evaluation['distance_meters'];

                    if (! $evaluation['inside']) {
                        $flags[] = AttendanceRecord::FLAG_OUTSIDE_CLOCK_OUT;
                    }
                }

                if ($accuracyMeters !== null && $accuracyMeters > GeofenceService::POOR_ACCURACY_METERS) {
                    $flags[] = AttendanceRecord::FLAG_POOR_ACCURACY;
                }
            }

            if ($userAgent && $record->clock_in_user_agent && $userAgent !== $record->clock_in_user_agent) {
                $flags[] = AttendanceRecord::FLAG_DEVICE_CHANGE;
            }

            $grossMinutes = max(0, (int) AttendanceRecord::utcTime($record->clock_in_at)->diffInMinutes($now));

            $record->update([
                'clock_out_at' => $now,
                'clock_out_latitude' => $latitude,
                'clock_out_longitude' => $longitude,
                'clock_out_accuracy_meters' => $accuracyMeters,
                'clock_out_distance_meters' => $distance,
                'clock_out_ip' => $ip,
                'clock_out_user_agent' => $userAgent,
                'gross_duration_minutes' => $grossMinutes,
                // Net worked minutes: gross minus completed lunch.
                'duration_minutes' => max(0, $grossMinutes - ($record->lunch_duration_minutes ?? 0)),
                ...$this->endCalculations($now, AttendanceRecord::utcTime($record->expected_end_at)),
                'flags' => array_values(array_unique($flags)) ?: null,
            ]);

            $record = $record->fresh();
            $newFlags = array_values(array_unique($flags));

            AttendanceEvent::log([
                'user_id' => $user->id,
                'actor_id' => $user->id,
                'attendance_record_id' => $record->id,
                'attendance_location_id' => $record->attendance_location_id,
                'event_type' => AttendanceEvent::TYPE_CLOCK_OUT,
                'result' => $newFlags ? AttendanceEvent::RESULT_FLAGGED : AttendanceEvent::RESULT_SUCCESS,
                'reason' => $newFlags
                    ? collect($newFlags)->map(fn (string $flag) => AttendanceRecord::FLAG_LABELS[$flag] ?? $flag)->implode('; ')
                    : null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $accuracyMeters,
                'distance_meters' => $distance,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'metadata' => [
                    'gross_duration_minutes' => $record->gross_duration_minutes,
                    'lunch_duration_minutes' => $record->lunch_duration_minutes,
                    'lunch_late_minutes' => $record->lunch_late_minutes,
                    'duration_minutes' => $record->duration_minutes,
                ],
            ]);

            return $record;
            });
        } catch (ValidationException $exception) {
            AttendanceEvent::log([
                'user_id' => $user->id,
                'actor_id' => $user->id,
                'event_type' => AttendanceEvent::TYPE_CLOCK_OUT,
                'result' => AttendanceEvent::RESULT_BLOCKED,
                'reason' => collect($exception->errors())->flatten()->first(),
                'latitude' => $latitude,
                'longitude' => $longitude,
                'accuracy_meters' => $accuracyMeters,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            throw $exception;
        }
    }

    /**
     * Start the one lunch break for the open record. Like clock
     * out, starting lunch is never blocked by location; outside or
     * missing evidence is flagged for admin review.
     *
     * @throws ValidationException when not clocked in or lunch was
     *                             already started/taken.
     */
    public function lunchOut(User $user, ?float $latitude, ?float $longitude, ?float $accuracyMeters, ?string $ip, ?string $userAgent): AttendanceRecord
    {
        try {
            return DB::transaction(function () use ($user, $latitude, $longitude, $accuracyMeters, $ip, $userAgent) {
                User::query()->whereKey($user->id)->lockForUpdate()->first();

                $record = $this->openRecordForUpdate($user);

                if (! $record) {
                    throw ValidationException::withMessages([
                        'latitude' => 'You are not clocked in, so you cannot start lunch.',
                    ]);
                }

                if ($record->isOnLunch()) {
                    throw ValidationException::withMessages([
                        'latitude' => 'You are already on lunch since '
                            .$record->lunchOutShopTime()->format('H:i').'.',
                    ]);
                }

                if ($record->lunch_out_at !== null) {
                    throw ValidationException::withMessages([
                        'latitude' => 'You already took lunch today, '
                            .$record->lunchOutShopTime()->format('H:i').' to '
                            .$record->lunchInShopTime()?->format('H:i').'. One lunch break per day.',
                    ]);
                }

                $now = now();
                $flags = $record->flags ?? [];
                $distance = null;
                $locationId = $record->attendance_location_id;

                if ($latitude === null || $longitude === null) {
                    $flags[] = AttendanceRecord::FLAG_MISSING_LUNCH_OUT_LOCATION;
                } else {
                    $evaluation = $this->geofence->evaluate(
                        AttendanceLocation::active()->get(),
                        $latitude,
                        $longitude,
                        $accuracyMeters,
                    );

                    if ($evaluation !== null) {
                        $distance = $evaluation['distance_meters'];
                        $locationId = $evaluation['location']->id;

                        if (! $evaluation['inside']) {
                            $flags[] = AttendanceRecord::FLAG_OUTSIDE_LUNCH_OUT;
                        }
                    }

                    if ($accuracyMeters !== null && $accuracyMeters > GeofenceService::POOR_ACCURACY_METERS) {
                        $flags[] = AttendanceRecord::FLAG_POOR_ACCURACY;
                    }
                }

                if ($userAgent && $record->clock_in_user_agent && $userAgent !== $record->clock_in_user_agent) {
                    $flags[] = AttendanceRecord::FLAG_DEVICE_CHANGE;
                }

                $allowed = $record->lunch_allowed_minutes
                    ?? AttendanceSetting::current()->lunch_allowed_minutes
                    ?? AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES;

                $record->update([
                    'lunch_allowed_minutes' => $allowed,
                    'lunch_out_at' => $now,
                    'lunch_out_latitude' => $latitude,
                    'lunch_out_longitude' => $longitude,
                    'lunch_out_accuracy_meters' => $accuracyMeters,
                    'lunch_out_distance_meters' => $distance,
                    'lunch_out_ip' => $ip,
                    'lunch_out_user_agent' => $userAgent,
                    'flags' => array_values(array_unique($flags)) ?: null,
                ]);

                $record = $record->fresh();
                $newFlags = array_values(array_unique($flags));

                AttendanceEvent::log([
                    'user_id' => $user->id,
                    'actor_id' => $user->id,
                    'attendance_record_id' => $record->id,
                    'attendance_location_id' => $locationId,
                    'event_type' => AttendanceEvent::TYPE_LUNCH_OUT,
                    'result' => $newFlags ? AttendanceEvent::RESULT_FLAGGED : AttendanceEvent::RESULT_SUCCESS,
                    'reason' => $newFlags
                        ? collect($newFlags)->map(fn (string $flag) => AttendanceRecord::FLAG_LABELS[$flag] ?? $flag)->implode('; ')
                        : null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'accuracy_meters' => $accuracyMeters,
                    'distance_meters' => $distance,
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                    'metadata' => [
                        'lunch_allowed_minutes' => $allowed,
                        'expected_lunch_return_at' => $record->expectedLunchReturnAt()?->toISOString(),
                    ],
                ]);

                return $record;
            });
        } catch (ValidationException $exception) {
            $this->logBlockedLunchAttempt($user, AttendanceEvent::TYPE_LUNCH_OUT, $exception, $latitude, $longitude, $accuracyMeters, $ip, $userAgent);

            throw $exception;
        }
    }

    /**
     * Clock back in from lunch. Like clock in, the return must be
     * inside an approved geofence. Taking longer than the allowed
     * snapshot (default 60 minutes) records the exact late minutes
     * and flags the record so admin sees it immediately.
     *
     * @throws ValidationException when not on lunch or outside
     *                             every active geofence.
     */
    public function lunchIn(User $user, float $latitude, float $longitude, ?float $accuracyMeters, ?string $ip, ?string $userAgent): AttendanceRecord
    {
        try {
            return DB::transaction(function () use ($user, $latitude, $longitude, $accuracyMeters, $ip, $userAgent) {
                User::query()->whereKey($user->id)->lockForUpdate()->first();

                $record = $this->openRecordForUpdate($user);

                if (! $record || $record->lunch_out_at === null) {
                    throw ValidationException::withMessages([
                        'latitude' => 'You are not on lunch, so there is nothing to clock back in from.',
                    ]);
                }

                if ($record->lunch_in_at !== null) {
                    throw ValidationException::withMessages([
                        'latitude' => 'You already clocked back in from lunch at '
                            .$record->lunchInShopTime()->format('H:i').'.',
                    ]);
                }

                $locations = AttendanceLocation::active()->get();

                if ($locations->isEmpty()) {
                    throw ValidationException::withMessages([
                        'latitude' => 'No attendance location is set up yet. Please contact admin.',
                    ]);
                }

                $evaluation = $this->geofence->evaluate($locations, $latitude, $longitude, $accuracyMeters);

                if (! $evaluation['inside']) {
                    throw ValidationException::withMessages([
                        'latitude' => 'You are about '.round($evaluation['distance_meters']).'m from '
                            .$evaluation['location']->name.'. Clocking back in from lunch is only allowed within '
                            .$evaluation['location']->radius_meters.'m of an approved location.',
                    ]);
                }

                $now = now();
                $flags = $record->flags ?? [];

                if ($accuracyMeters !== null && $accuracyMeters > GeofenceService::POOR_ACCURACY_METERS) {
                    $flags[] = AttendanceRecord::FLAG_POOR_ACCURACY;
                }

                if ($userAgent && $record->clock_in_user_agent && $userAgent !== $record->clock_in_user_agent) {
                    $flags[] = AttendanceRecord::FLAG_DEVICE_CHANGE;
                }

                $duration = max(0, (int) AttendanceRecord::utcTime($record->lunch_out_at)->diffInMinutes($now));
                $allowed = $record->lunchAllowedMinutes();
                $late = max(0, $duration - $allowed);

                if ($late > 0) {
                    $flags[] = AttendanceRecord::FLAG_LATE_BACK_FROM_LUNCH;
                }

                $record->update([
                    'lunch_in_at' => $now,
                    'lunch_in_latitude' => $latitude,
                    'lunch_in_longitude' => $longitude,
                    'lunch_in_accuracy_meters' => $accuracyMeters,
                    'lunch_in_distance_meters' => $evaluation['distance_meters'],
                    'lunch_in_ip' => $ip,
                    'lunch_in_user_agent' => $userAgent,
                    'lunch_duration_minutes' => $duration,
                    'lunch_late_minutes' => $late,
                    'flags' => array_values(array_unique($flags)) ?: null,
                ]);

                $record = $record->fresh();
                $newFlags = array_values(array_unique($flags));
                $reasonParts = collect($newFlags)
                    ->map(fn (string $flag) => AttendanceRecord::FLAG_LABELS[$flag] ?? $flag)
                    ->all();

                if ($late > 0) {
                    $reasonParts[] = 'Back from lunch '.$late.'m late (lunch '
                        .AttendanceRecord::formatMinutes($duration)
                        .', allowed '.$allowed.'m)';
                }

                AttendanceEvent::log([
                    'user_id' => $user->id,
                    'actor_id' => $user->id,
                    'attendance_record_id' => $record->id,
                    'attendance_location_id' => $evaluation['location']->id,
                    'event_type' => AttendanceEvent::TYPE_LUNCH_IN,
                    'result' => $newFlags ? AttendanceEvent::RESULT_FLAGGED : AttendanceEvent::RESULT_SUCCESS,
                    'reason' => $reasonParts ? implode('; ', $reasonParts) : null,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'accuracy_meters' => $accuracyMeters,
                    'distance_meters' => $evaluation['distance_meters'],
                    'ip_address' => $ip,
                    'user_agent' => $userAgent,
                    'metadata' => [
                        'lunch_duration_minutes' => $duration,
                        'lunch_allowed_minutes' => $allowed,
                        'lunch_late_minutes' => $late,
                    ],
                ]);

                return $record;
            });
        } catch (ValidationException $exception) {
            $this->logBlockedLunchAttempt($user, AttendanceEvent::TYPE_LUNCH_IN, $exception, $latitude, $longitude, $accuracyMeters, $ip, $userAgent);

            throw $exception;
        }
    }

    private function openRecordForUpdate(User $user): ?AttendanceRecord
    {
        return AttendanceRecord::query()
            ->where('user_id', $user->id)
            ->whereNull('clock_out_at')
            ->lockForUpdate()
            ->first();
    }

    private function logBlockedLunchAttempt(User $user, string $eventType, ValidationException $exception, ?float $latitude, ?float $longitude, ?float $accuracyMeters, ?string $ip, ?string $userAgent): void
    {
        $evaluation = ($latitude !== null && $longitude !== null)
            ? $this->geofence->evaluate(AttendanceLocation::active()->get(), $latitude, $longitude, $accuracyMeters)
            : null;

        $open = AttendanceRecord::query()
            ->where('user_id', $user->id)
            ->whereNull('clock_out_at')
            ->first();

        AttendanceEvent::log([
            'user_id' => $user->id,
            'actor_id' => $user->id,
            'attendance_record_id' => $open?->id,
            'attendance_location_id' => $evaluation['location']->id ?? $open?->attendance_location_id,
            'event_type' => $eventType,
            'result' => AttendanceEvent::RESULT_BLOCKED,
            'reason' => collect($exception->errors())->flatten()->first(),
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy_meters' => $accuracyMeters,
            'distance_meters' => $evaluation['distance_meters'] ?? null,
            'ip_address' => $ip,
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Admin correction with an audit record. Times arrive as shop
     * timezone wall times from the form and are stored in UTC.
     * Lunch times are only changed when $lunchProvided is true;
     * then both lunch out and lunch in must be given, or both
     * cleared. Duration, lunch length and late-back minutes are
     * recalculated against the record snapshots.
     *
     * @throws ValidationException when times are out of order.
     */
    public function correct(AttendanceRecord $record, User $actor, string $clockInLocal, ?string $clockOutLocal, string $reason, ?string $lunchOutLocal = null, ?string $lunchInLocal = null, bool $lunchProvided = false): AttendanceRecord
    {
        $clockIn = Carbon::parse($clockInLocal, AttendanceRecord::TIMEZONE)->utc();
        $clockOut = $clockOutLocal
            ? Carbon::parse($clockOutLocal, AttendanceRecord::TIMEZONE)->utc()
            : null;
        $lunchOut = $lunchOutLocal
            ? Carbon::parse($lunchOutLocal, AttendanceRecord::TIMEZONE)->utc()
            : null;
        $lunchIn = $lunchInLocal
            ? Carbon::parse($lunchInLocal, AttendanceRecord::TIMEZONE)->utc()
            : null;

        if ($clockOut !== null && $clockOut->lt($clockIn)) {
            throw ValidationException::withMessages([
                'clock_out_at' => 'Clock out cannot be before clock in.',
            ]);
        }

        if ($lunchProvided && (($lunchOut === null) !== ($lunchIn === null))) {
            throw ValidationException::withMessages([
                'lunch_in_at' => 'Give both lunch out and lunch in times, or clear both.',
            ]);
        }

        return DB::transaction(function () use ($record, $actor, $clockIn, $clockOut, $reason, $lunchOut, $lunchIn, $lunchProvided) {
            $record = AttendanceRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

            if (! $lunchProvided) {
                $lunchOut = $record->lunch_out_at
                    ? Carbon::parse(AttendanceRecord::utcTime($record->lunch_out_at)->format('Y-m-d H:i:s'), 'UTC')
                    : null;
                $lunchIn = $record->lunch_in_at
                    ? Carbon::parse(AttendanceRecord::utcTime($record->lunch_in_at)->format('Y-m-d H:i:s'), 'UTC')
                    : null;
            }

            // An open lunch (out with no return yet) is a live state,
            // not a correction: it only survives a correction that
            // does not touch lunch and keeps the record open.
            $openLunch = $lunchOut !== null && $lunchIn === null;

            if ($openLunch && ($lunchProvided || $clockOut !== null)) {
                throw ValidationException::withMessages([
                    'lunch_in_at' => 'This record is on lunch. Give the lunch return time, or clear both lunch times.',
                ]);
            }

            if ($lunchOut !== null && $lunchOut->lt($clockIn)) {
                throw ValidationException::withMessages([
                    'lunch_out_at' => 'Lunch out cannot be before clock in.',
                ]);
            }

            if ($lunchIn !== null && $lunchOut !== null && ! $lunchIn->gt($lunchOut)) {
                throw ValidationException::withMessages([
                    'lunch_in_at' => 'Lunch return must be after lunch out.',
                ]);
            }

            if ($lunchIn !== null && $clockOut !== null && $lunchIn->gt($clockOut)) {
                throw ValidationException::withMessages([
                    'lunch_in_at' => 'Lunch return cannot be after clock out.',
                ]);
            }

            $allowed = $record->lunch_allowed_minutes
                ?? AttendanceSetting::current()->lunch_allowed_minutes
                ?? AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES;
            $lunchDuration = ($lunchOut !== null && $lunchIn !== null)
                ? max(0, (int) $lunchOut->diffInMinutes($lunchIn))
                : null;
            $lunchLate = $lunchDuration === null ? null : max(0, $lunchDuration - $allowed);
            $gross = $clockOut ? max(0, (int) $clockIn->diffInMinutes($clockOut)) : null;

            $flags = collect($record->flags ?? [])
                ->reject(fn (string $flag) => $flag === AttendanceRecord::FLAG_LATE_BACK_FROM_LUNCH)
                ->values()
                ->all();

            if (($lunchLate ?? 0) > 0) {
                $flags[] = AttendanceRecord::FLAG_LATE_BACK_FROM_LUNCH;
            }

            $record->corrections()->create([
                'corrected_by' => $actor->id,
                'original_clock_in_at' => $record->clock_in_at,
                'corrected_clock_in_at' => $clockIn,
                'original_clock_out_at' => $record->clock_out_at,
                'corrected_clock_out_at' => $clockOut,
                'original_lunch_out_at' => $record->lunch_out_at,
                'corrected_lunch_out_at' => $lunchOut,
                'original_lunch_in_at' => $record->lunch_in_at,
                'corrected_lunch_in_at' => $lunchIn,
                'reason' => $reason,
            ]);

            $attendanceDate = $clockIn->copy()->setTimezone(AttendanceRecord::TIMEZONE)->toDateString();
            $expectedStart = $this->shiftExpectedToDate($record->expected_start_at, $attendanceDate);
            $expectedEnd = $this->shiftExpectedToDate($record->expected_end_at, $attendanceDate);

            $record->update([
                'clock_in_at' => $clockIn,
                'clock_out_at' => $clockOut,
                'lunch_out_at' => $lunchOut,
                'lunch_in_at' => $lunchIn,
                'lunch_allowed_minutes' => $allowed,
                'lunch_duration_minutes' => $lunchDuration,
                'lunch_late_minutes' => $lunchLate,
                'attendance_date' => $attendanceDate,
                'expected_start_at' => $expectedStart,
                'expected_end_at' => $expectedEnd,
                'gross_duration_minutes' => $gross,
                'duration_minutes' => $gross === null
                    ? null
                    : max(0, $gross - ($lunchDuration ?? 0)),
                'flags' => array_values(array_unique($flags)) ?: null,
                ...$this->startCalculations($clockIn, $expectedStart, $record->late_grace_minutes ?? 0),
                ...($clockOut
                    ? $this->endCalculations($clockOut, $expectedEnd)
                    : ['early_leave_minutes' => null, 'overtime_minutes' => null]),
            ]);

            AttendanceEvent::log([
                'user_id' => $record->user_id,
                'actor_id' => $actor->id,
                'attendance_record_id' => $record->id,
                'attendance_location_id' => $record->attendance_location_id,
                'event_type' => AttendanceEvent::TYPE_CORRECTION,
                'result' => AttendanceEvent::RESULT_SUCCESS,
                'reason' => $reason,
                'metadata' => [
                    'lunch_duration_minutes' => $lunchDuration,
                    'lunch_late_minutes' => $lunchLate,
                ],
            ]);

            return $record->fresh();
        });
    }

    /**
     * Late is counted after the grace minutes snapshot. Early
     * arrival is simply how long before the expected start the
     * employee clocked in. Both are null on a non-working day.
     *
     * @return array{late_minutes: ?int, early_arrival_minutes: ?int}
     */
    private function startCalculations(CarbonInterface $clockIn, ?CarbonInterface $expectedStart, int $graceMinutes): array
    {
        if ($expectedStart === null) {
            return ['late_minutes' => null, 'early_arrival_minutes' => null];
        }

        return [
            'late_minutes' => max(0, (int) $expectedStart->copy()->addMinutes($graceMinutes)->diffInMinutes($clockIn, false)),
            'early_arrival_minutes' => max(0, (int) $clockIn->diffInMinutes($expectedStart, false)),
        ];
    }

    /**
     * @return array{early_leave_minutes: ?int, overtime_minutes: ?int}
     */
    private function endCalculations(CarbonInterface $clockOut, ?CarbonInterface $expectedEnd): array
    {
        if ($expectedEnd === null) {
            return ['early_leave_minutes' => null, 'overtime_minutes' => null];
        }

        return [
            'early_leave_minutes' => max(0, (int) $clockOut->diffInMinutes($expectedEnd, false)),
            'overtime_minutes' => max(0, (int) $expectedEnd->diffInMinutes($clockOut, false)),
        ];
    }

    /**
     * Keep the snapshot expected wall time, moved to the corrected
     * attendance date, so a correction never picks up a newer
     * schedule.
     */
    private function shiftExpectedToDate(?CarbonInterface $expected, string $attendanceDate): ?Carbon
    {
        if ($expected === null) {
            return null;
        }

        $wallTime = AttendanceRecord::shopTime($expected)->format('H:i');

        return Carbon::parse($attendanceDate.' '.$wallTime, AttendanceRecord::TIMEZONE)->utc();
    }

    /**
     * Suspicious-evidence flags for a clock in. A browser cannot
     * reliably detect mock locations, so these are review signals,
     * not proof.
     *
     * @return list<string>
     */
    private function flagsFor(User $user, float $latitude, float $longitude, ?float $accuracyMeters, ?string $userAgent): array
    {
        $flags = [];

        if ($accuracyMeters !== null && $accuracyMeters > GeofenceService::POOR_ACCURACY_METERS) {
            $flags[] = AttendanceRecord::FLAG_POOR_ACCURACY;
        }

        $previous = AttendanceRecord::query()
            ->where('user_id', $user->id)
            ->latest('clock_in_at')
            ->first();

        if ($previous) {
            if ($previous->clock_in_latitude !== null
                && round((float) $previous->clock_in_latitude, 7) === round($latitude, 7)
                && round((float) $previous->clock_in_longitude, 7) === round($longitude, 7)) {
                $flags[] = AttendanceRecord::FLAG_REPEATED_COORDINATES;
            }

            if ($userAgent && $previous->clock_in_user_agent && $userAgent !== $previous->clock_in_user_agent) {
                $flags[] = AttendanceRecord::FLAG_DEVICE_CHANGE;
            }
        }

        return $flags;
    }
}
