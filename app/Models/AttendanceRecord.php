<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    /** Shop timezone used for the attendance day and display. */
    public const TIMEZONE = 'Africa/Addis_Ababa';

    public const FLAG_POOR_ACCURACY = 'poor_accuracy';

    public const FLAG_OUTSIDE_CLOCK_OUT = 'outside_clock_out';

    public const FLAG_REPEATED_COORDINATES = 'repeated_coordinates';

    public const FLAG_DEVICE_CHANGE = 'device_change';

    public const FLAG_MISSING_CLOCK_OUT_LOCATION = 'missing_clock_out_location';

    public const FLAG_NON_WORKING_DAY = 'non_working_day';

    public const FLAG_OUTSIDE_LUNCH_OUT = 'outside_lunch_out';

    public const FLAG_MISSING_LUNCH_OUT_LOCATION = 'missing_lunch_out_location';

    public const FLAG_LATE_BACK_FROM_LUNCH = 'late_back_from_lunch';

    public const FLAG_LABELS = [
        self::FLAG_POOR_ACCURACY => 'Poor GPS accuracy',
        self::FLAG_OUTSIDE_CLOCK_OUT => 'Clocked out outside the area',
        self::FLAG_REPEATED_COORDINATES => 'Same coordinates as previous record',
        self::FLAG_DEVICE_CHANGE => 'Device changed',
        self::FLAG_MISSING_CLOCK_OUT_LOCATION => 'No location on clock out',
        self::FLAG_NON_WORKING_DAY => 'Clocked in on a non-working day',
        self::FLAG_OUTSIDE_LUNCH_OUT => 'Started lunch outside the area',
        self::FLAG_MISSING_LUNCH_OUT_LOCATION => 'No location on lunch out',
        self::FLAG_LATE_BACK_FROM_LUNCH => 'Back from lunch late',
    ];

    protected $fillable = [
        'user_id',
        'attendance_location_id',
        'attendance_date',
        'clock_in_at',
        'clock_out_at',
        'clock_in_latitude',
        'clock_in_longitude',
        'clock_in_accuracy_meters',
        'clock_in_distance_meters',
        'clock_in_ip',
        'clock_in_user_agent',
        'clock_out_latitude',
        'clock_out_longitude',
        'clock_out_accuracy_meters',
        'clock_out_distance_meters',
        'clock_out_ip',
        'clock_out_user_agent',
        'duration_minutes',
        'gross_duration_minutes',
        'lunch_allowed_minutes',
        'lunch_out_at',
        'lunch_in_at',
        'lunch_out_latitude',
        'lunch_out_longitude',
        'lunch_out_accuracy_meters',
        'lunch_out_distance_meters',
        'lunch_out_ip',
        'lunch_out_user_agent',
        'lunch_in_latitude',
        'lunch_in_longitude',
        'lunch_in_accuracy_meters',
        'lunch_in_distance_meters',
        'lunch_in_ip',
        'lunch_in_user_agent',
        'lunch_duration_minutes',
        'lunch_late_minutes',
        'is_working_day',
        'expected_start_at',
        'expected_end_at',
        'late_grace_minutes',
        'late_minutes',
        'early_arrival_minutes',
        'early_leave_minutes',
        'overtime_minutes',
        'flags',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
            'clock_in_latitude' => 'float',
            'clock_in_longitude' => 'float',
            'clock_in_accuracy_meters' => 'float',
            'clock_in_distance_meters' => 'float',
            'clock_out_latitude' => 'float',
            'clock_out_longitude' => 'float',
            'clock_out_accuracy_meters' => 'float',
            'clock_out_distance_meters' => 'float',
            'duration_minutes' => 'integer',
            'gross_duration_minutes' => 'integer',
            'lunch_allowed_minutes' => 'integer',
            'lunch_out_at' => 'datetime',
            'lunch_in_at' => 'datetime',
            'lunch_out_latitude' => 'float',
            'lunch_out_longitude' => 'float',
            'lunch_out_accuracy_meters' => 'float',
            'lunch_out_distance_meters' => 'float',
            'lunch_in_latitude' => 'float',
            'lunch_in_longitude' => 'float',
            'lunch_in_accuracy_meters' => 'float',
            'lunch_in_distance_meters' => 'float',
            'lunch_duration_minutes' => 'integer',
            'lunch_late_minutes' => 'integer',
            'is_working_day' => 'boolean',
            'expected_start_at' => 'datetime',
            'expected_end_at' => 'datetime',
            'late_grace_minutes' => 'integer',
            'late_minutes' => 'integer',
            'early_arrival_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'overtime_minutes' => 'integer',
            'flags' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'attendance_location_id');
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(AttendanceCorrection::class)->latest();
    }

    public function isOpen(): bool
    {
        return $this->clock_out_at === null;
    }

    public function isOnLunch(): bool
    {
        return $this->isOpen() && $this->lunch_out_at !== null && $this->lunch_in_at === null;
    }

    public function hasCompletedLunch(): bool
    {
        return $this->lunch_out_at !== null && $this->lunch_in_at !== null;
    }

    public function statusLabel(): string
    {
        if ($this->isOnLunch()) {
            return 'On lunch';
        }

        return $this->isOpen() ? 'Clocked in' : 'Clocked out';
    }

    /** @return list<string> */
    public function flagLabels(): array
    {
        return collect($this->flags ?? [])
            ->map(fn (string $flag) => self::FLAG_LABELS[$flag] ?? $flag)
            ->values()
            ->all();
    }

    public function hasFlags(): bool
    {
        return ! empty($this->flags);
    }

    /**
     * Timestamps are stored as UTC wall times. Re-read the wall
     * time as UTC explicitly so display never depends on the
     * timezone of the Carbon instance Eloquent hands back.
     */
    public static function utcTime(?CarbonInterface $time): ?CarbonInterface
    {
        return $time
            ? \Carbon\Carbon::parse($time->format('Y-m-d H:i:s'), 'UTC')
            : null;
    }

    public static function shopTime(?CarbonInterface $time): ?CarbonInterface
    {
        return self::utcTime($time)?->setTimezone(self::TIMEZONE);
    }

    public function clockInShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->clock_in_at);
    }

    public function clockOutShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->clock_out_at);
    }

    public function expectedStartShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->expected_start_at);
    }

    public function expectedEndShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->expected_end_at);
    }

    public function lunchOutShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->lunch_out_at);
    }

    public function lunchInShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->lunch_in_at);
    }

    /** Allowed lunch minutes snapshot; old records default to 60. */
    public function lunchAllowedMinutes(): int
    {
        return $this->lunch_allowed_minutes ?? AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES;
    }

    /** When the employee is due back from lunch, as a UTC instant. */
    public function expectedLunchReturnAt(): ?CarbonInterface
    {
        return $this->lunch_out_at
            ? self::utcTime($this->lunch_out_at)->addMinutes($this->lunchAllowedMinutes())
            : null;
    }

    public function expectedLunchReturnShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->expectedLunchReturnAt());
    }

    /** Lunch minutes so far: completed length, or elapsed while out. */
    public function lunchMinutesSoFar(): ?int
    {
        if ($this->lunch_duration_minutes !== null) {
            return $this->lunch_duration_minutes;
        }

        if ($this->lunch_out_at === null) {
            return null;
        }

        $end = $this->lunch_in_at ? self::utcTime($this->lunch_in_at) : now();

        return max(0, (int) self::utcTime($this->lunch_out_at)->diffInMinutes($end));
    }

    /** Minutes past the allowed lunch length, live while still out. */
    public function lunchOverdueMinutes(): int
    {
        if ($this->lunch_late_minutes !== null) {
            return $this->lunch_late_minutes;
        }

        $elapsed = $this->lunchMinutesSoFar();

        return $elapsed === null ? 0 : max(0, $elapsed - $this->lunchAllowedMinutes());
    }

    public function isLateBackFromLunch(): bool
    {
        return ($this->lunch_late_minutes ?? 0) > 0;
    }

    /** Gross minutes clock in to clock out (or so far), lunch included. */
    public function grossMinutes(): int
    {
        if ($this->gross_duration_minutes !== null) {
            return $this->gross_duration_minutes;
        }

        $end = $this->clock_out_at ? self::utcTime($this->clock_out_at) : now();

        return max(0, (int) self::utcTime($this->clock_in_at)->diffInMinutes($end));
    }

    /**
     * Net worked minutes: gross minus lunch. Pauses while the
     * employee is on lunch, and is the final duration_minutes
     * once clocked out.
     */
    public function workedMinutes(): int
    {
        if ($this->duration_minutes !== null) {
            return $this->duration_minutes;
        }

        if ($this->isOnLunch()) {
            return max(0, (int) self::utcTime($this->clock_in_at)
                ->diffInMinutes(self::utcTime($this->lunch_out_at)));
        }

        return max(0, $this->grossMinutes() - ($this->lunch_duration_minutes ?? 0));
    }

    public static function formatMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        return intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
    }
}
