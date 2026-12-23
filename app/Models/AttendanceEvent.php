<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit log of every attendance attempt and admin change,
 * including blocked attempts that never become a record.
 */
class AttendanceEvent extends Model
{
    public const TYPE_CLOCK_IN = 'clock_in';

    public const TYPE_CLOCK_OUT = 'clock_out';

    public const TYPE_LUNCH_OUT = 'lunch_out';

    public const TYPE_LUNCH_IN = 'lunch_in';

    public const TYPE_CORRECTION = 'correction';

    public const TYPE_LOCATION_CREATED = 'location_created';

    public const TYPE_LOCATION_UPDATED = 'location_updated';

    public const TYPE_LOCATION_TOGGLED = 'location_toggled';

    public const TYPE_SCHEDULE_UPDATED = 'schedule_updated';

    public const TYPE_LABELS = [
        self::TYPE_CLOCK_IN => 'Clock in',
        self::TYPE_CLOCK_OUT => 'Clock out',
        self::TYPE_LUNCH_OUT => 'Lunch out',
        self::TYPE_LUNCH_IN => 'Back from lunch',
        self::TYPE_CORRECTION => 'Correction',
        self::TYPE_LOCATION_CREATED => 'Location added',
        self::TYPE_LOCATION_UPDATED => 'Location updated',
        self::TYPE_LOCATION_TOGGLED => 'Location activated/deactivated',
        self::TYPE_SCHEDULE_UPDATED => 'Schedule updated',
    ];

    public const RESULT_SUCCESS = 'success';

    public const RESULT_BLOCKED = 'blocked';

    public const RESULT_FLAGGED = 'flagged';

    protected $fillable = [
        'user_id',
        'actor_id',
        'attendance_record_id',
        'attendance_location_id',
        'event_type',
        'result',
        'reason',
        'latitude',
        'longitude',
        'accuracy_meters',
        'distance_meters',
        'ip_address',
        'user_agent',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'accuracy_meters' => 'float',
            'distance_meters' => 'float',
            'metadata' => 'array',
        ];
    }

    public static function log(array $attributes): self
    {
        return self::create($attributes);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(AttendanceLocation::class, 'attendance_location_id');
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->event_type] ?? $this->event_type;
    }

    public function shopTime(): ?\Carbon\CarbonInterface
    {
        return AttendanceRecord::shopTime($this->created_at);
    }
}
