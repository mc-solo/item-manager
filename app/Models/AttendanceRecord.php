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

    public const FLAG_LABELS = [
        self::FLAG_POOR_ACCURACY => 'Poor GPS accuracy',
        self::FLAG_OUTSIDE_CLOCK_OUT => 'Clocked out outside the area',
        self::FLAG_REPEATED_COORDINATES => 'Same coordinates as previous record',
        self::FLAG_DEVICE_CHANGE => 'Device changed',
        self::FLAG_MISSING_CLOCK_OUT_LOCATION => 'No location on clock out',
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

    public static function shopTime(?CarbonInterface $time): ?CarbonInterface
    {
        return $time?->copy()->setTimezone(self::TIMEZONE);
    }

    public function clockInShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->clock_in_at);
    }

    public function clockOutShopTime(): ?CarbonInterface
    {
        return self::shopTime($this->clock_out_at);
    }

    /** Worked time so far, or the final duration once clocked out. */
    public function workedMinutes(): int
    {
        if ($this->duration_minutes !== null) {
            return $this->duration_minutes;
        }

        return max(0, (int) $this->clock_in_at->diffInMinutes(now()));
    }

    public static function formatMinutes(?int $minutes): string
    {
        if ($minutes === null) {
            return '-';
        }

        return intdiv($minutes, 60).'h '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT).'m';
    }
}
