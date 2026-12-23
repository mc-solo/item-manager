<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Singleton attendance schedule, adjustable by admin.
 *
 * Defaults: Monday to Saturday, 08:30 to 18:30, no late grace,
 * 60 minutes allowed for lunch.
 * Times are 24-hour shop wall times in Africa/Addis_Ababa.
 * Changing the schedule only affects future clock ins; existing
 * records keep the snapshot taken when they clocked in.
 */
class AttendanceSetting extends Model
{
    /** ISO day numbers: 1 Monday to 7 Sunday. */
    public const DAY_LABELS = [
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
        7 => 'Sunday',
    ];

    public const DEFAULT_WORKING_DAYS = [1, 2, 3, 4, 5, 6];

    public const DEFAULT_START_TIME = '08:30';

    public const DEFAULT_END_TIME = '18:30';

    public const DEFAULT_LUNCH_ALLOWED_MINUTES = 60;

    protected $fillable = [
        'working_days',
        'start_time',
        'end_time',
        'late_grace_minutes',
        'lunch_allowed_minutes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'late_grace_minutes' => 'integer',
            'lunch_allowed_minutes' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->firstOrCreate([], [
            'working_days' => self::DEFAULT_WORKING_DAYS,
            'start_time' => self::DEFAULT_START_TIME,
            'end_time' => self::DEFAULT_END_TIME,
            'late_grace_minutes' => 0,
            'lunch_allowed_minutes' => self::DEFAULT_LUNCH_ALLOWED_MINUTES,
        ]);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @return list<int> */
    public function workingDays(): array
    {
        return array_values(array_map('intval', $this->working_days ?? []));
    }

    public function isWorkingDay(CarbonInterface $shopDate): bool
    {
        return in_array((int) $shopDate->isoWeekday(), $this->workingDays(), true);
    }

    /**
     * Expected start and end as UTC instants for a shop date, or
     * nulls on a non-working day.
     *
     * @return array{start: ?Carbon, end: ?Carbon}
     */
    public function expectedTimesFor(CarbonInterface $shopDate): array
    {
        if (! $this->isWorkingDay($shopDate)) {
            return ['start' => null, 'end' => null];
        }

        $date = $shopDate->format('Y-m-d');

        return [
            'start' => Carbon::parse($date.' '.$this->start_time, AttendanceRecord::TIMEZONE)->utc(),
            'end' => Carbon::parse($date.' '.$this->end_time, AttendanceRecord::TIMEZONE)->utc(),
        ];
    }

    public function workingDaysLabel(): string
    {
        $days = $this->workingDays();

        if ($days === self::DEFAULT_WORKING_DAYS) {
            return 'Monday to Saturday';
        }

        return collect($days)
            ->map(fn (int $day) => self::DAY_LABELS[$day] ?? $day)
            ->implode(', ');
    }

    public function scheduleLabel(): string
    {
        return $this->workingDaysLabel().', '.$this->start_time.' to '.$this->end_time;
    }
}
