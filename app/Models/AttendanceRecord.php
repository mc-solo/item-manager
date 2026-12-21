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

    public const FLAG_LABELS = [
        self::FLAG_POOR_ACCURACY => 'Poor GPS accuracy',
        self::FLAG_OUTSIDE_CLOCK_OUT => 'Clocked out outside the area',
        self::FLAG_REPEATED_COORDINATES => 'Same coordinates as previous record',
        self::FLAG_DEVICE_CHANGE => 'Device changed',
        self::FLAG_MISSING_CLOCK_OUT_LOCATION => 'No location on clock out',
        self::FLAG_NON_WORKING_DAY => 'Clocked in on a non-working day',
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

    public function statusLabel(): string
    {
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

    /** Worked time so far, or the final duration once clocked out. */
    public function workedMinutes(): int
    {
        if ($this->duration_minutes !== null) {
            return $this->duration_minutes;
        }

        return max(0, (int) self::utcTime($this->clock_in_at)->diffInMinutes(now()));
    }

    public static function formatMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        return intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
    }
}
