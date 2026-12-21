<?php

namespace App\Services;

use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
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

            return AttendanceRecord::create([
                'user_id' => $user->id,
                'attendance_location_id' => $evaluation['location']->id,
                'attendance_date' => $now->copy()->setTimezone(AttendanceRecord::TIMEZONE)->toDateString(),
                'clock_in_at' => $now,
                'clock_in_latitude' => $latitude,
                'clock_in_longitude' => $longitude,
                'clock_in_accuracy_meters' => $accuracyMeters,
                'clock_in_distance_meters' => $evaluation['distance_meters'],
                'clock_in_ip' => $ip,
                'clock_in_user_agent' => $userAgent,
                'flags' => $flags ?: null,
            ]);
        });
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
                'duration_minutes' => max(0, (int) $record->clock_in_at->diffInMinutes($now)),
                'flags' => array_values(array_unique($flags)) ?: null,
            ]);

            return $record->fresh();
        });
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

            $record->update([
                'clock_in_at' => $clockIn,
                'clock_out_at' => $clockOut,
                'attendance_date' => $clockIn->copy()->setTimezone(AttendanceRecord::TIMEZONE)->toDateString(),
                'duration_minutes' => $clockOut
                    ? max(0, (int) $clockIn->diffInMinutes($clockOut))
                    : null,
            ]);

            return $record->fresh();
        });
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
