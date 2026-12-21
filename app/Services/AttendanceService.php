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
 * Clock in, clock out and admin corrections.
 *
 * Server time is the only time recorded. Timestamps are stored in
 * UTC like the rest of the app; the attendance day and all display
 * times use the shop timezone. Shift, late and salary rules are
 * intentionally not here yet, those are undecided.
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

            $record->update([
                'clock_out_at' => $now,
                'clock_out_latitude' => $latitude,
                'clock_out_longitude' => $longitude,
                'clock_out_accuracy_meters' => $accuracyMeters,
                'clock_out_distance_meters' => $distance,
                'clock_out_ip' => $ip,
                'clock_out_user_agent' => $userAgent,
                'duration_minutes' => max(0, (int) AttendanceRecord::utcTime($record->clock_in_at)->diffInMinutes($now)),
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
     * Admin correction with an audit record. Times arrive as shop
     * timezone wall times from the form and are stored in UTC.
     *
     * @throws ValidationException when clock out is before clock in.
     */
    public function correct(AttendanceRecord $record, User $actor, string $clockInLocal, ?string $clockOutLocal, string $reason): AttendanceRecord
    {
        $clockIn = Carbon::parse($clockInLocal, AttendanceRecord::TIMEZONE)->utc();
        $clockOut = $clockOutLocal
            ? Carbon::parse($clockOutLocal, AttendanceRecord::TIMEZONE)->utc()
            : null;

        if ($clockOut !== null && $clockOut->lt($clockIn)) {
            throw ValidationException::withMessages([
                'clock_out_at' => 'Clock out cannot be before clock in.',
            ]);
        }

        return DB::transaction(function () use ($record, $actor, $clockIn, $clockOut, $reason) {
            $record = AttendanceRecord::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();

            $record->corrections()->create([
                'corrected_by' => $actor->id,
                'original_clock_in_at' => $record->clock_in_at,
                'corrected_clock_in_at' => $clockIn,
                'original_clock_out_at' => $record->clock_out_at,
                'corrected_clock_out_at' => $clockOut,
                'reason' => $reason,
            ]);

            $attendanceDate = $clockIn->copy()->setTimezone(AttendanceRecord::TIMEZONE)->toDateString();
            $expectedStart = $this->shiftExpectedToDate($record->expected_start_at, $attendanceDate);
            $expectedEnd = $this->shiftExpectedToDate($record->expected_end_at, $attendanceDate);

            $record->update([
                'clock_in_at' => $clockIn,
                'clock_out_at' => $clockOut,
                'attendance_date' => $attendanceDate,
                'expected_start_at' => $expectedStart,
                'expected_end_at' => $expectedEnd,
                'duration_minutes' => $clockOut
                    ? max(0, (int) $clockIn->diffInMinutes($clockOut))
                    : null,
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
