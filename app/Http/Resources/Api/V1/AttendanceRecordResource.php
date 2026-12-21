<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AttendanceRecord;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Attendance record shape shared by the employee and admin API.
 *
 * Timestamps are ISO 8601 in UTC; the *_local_* fields are the same
 * instants in the shop timezone, with 24-hour clock times. IP and
 * user agent evidence is only included when the resource is built
 * for an admin (view_all_attendance / manage_attendance) response.
 */
class AttendanceRecordResource extends JsonResource
{
    public function __construct($resource, private readonly bool $adminEvidence = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $record = $this->resource;

        $data = [
            'id' => $record->id,
            'user_id' => $record->user_id,
            'employee_id' => $record->user_id,
            'employee' => $this->whenLoaded('user', fn () => $record->user ? [
                'id' => $record->user->id,
                'name' => $record->user->name,
                'username' => $record->user->username,
                'role' => $record->user->role,
            ] : null),
            'attendance_date' => $record->attendance_date?->format('Y-m-d'),
            'is_working_day' => $record->is_working_day === null ? null : (bool) $record->is_working_day,
            'status' => $record->isOpen() ? 'clocked_in' : 'clocked_out',
            'is_open' => $record->isOpen(),
            'clock_in_at' => self::iso($record->clock_in_at),
            'clock_in_local_datetime' => self::localDateTime($record->clock_in_at),
            'clock_in_local_time' => self::localTime($record->clock_in_at),
            'clock_out_at' => self::iso($record->clock_out_at),
            'clock_out_local_datetime' => self::localDateTime($record->clock_out_at),
            'clock_out_local_time' => self::localTime($record->clock_out_at),
            'expected_start_at' => self::iso($record->expected_start_at),
            'expected_start_local_time' => self::localTime($record->expected_start_at),
            'expected_end_at' => self::iso($record->expected_end_at),
            'expected_end_local_time' => self::localTime($record->expected_end_at),
            'late_grace_minutes' => $record->late_grace_minutes,
            'late_minutes' => $record->late_minutes,
            'is_late' => ($record->late_minutes ?? 0) > 0,
            'early_arrival_minutes' => $record->early_arrival_minutes,
            'early_leave_minutes' => $record->early_leave_minutes,
            'overtime_minutes' => $record->overtime_minutes,
            'duration_minutes' => $record->duration_minutes,
            'worked_minutes' => $record->workedMinutes(),
            'flags' => array_values($record->flags ?? []),
            'flag_labels' => $record->flagLabels(),
            'is_flagged' => $record->hasFlags(),
            'location' => $this->whenLoaded('location', fn () => $record->location
                ? (new AttendanceLocationResource($record->location))->toArray($request)
                : null),
            'attendance_location_id' => $record->attendance_location_id,
            'clock_in_latitude' => $record->clock_in_latitude,
            'clock_in_longitude' => $record->clock_in_longitude,
            'clock_in_accuracy_meters' => $record->clock_in_accuracy_meters,
            'clock_in_distance_meters' => $record->clock_in_distance_meters,
            'clock_out_latitude' => $record->clock_out_latitude,
            'clock_out_longitude' => $record->clock_out_longitude,
            'clock_out_accuracy_meters' => $record->clock_out_accuracy_meters,
            'clock_out_distance_meters' => $record->clock_out_distance_meters,
            'created_at' => $record->created_at?->toISOString(),
            'updated_at' => $record->updated_at?->toISOString(),
        ];

        if ($this->adminEvidence) {
            $data['clock_in_ip'] = $record->clock_in_ip;
            $data['clock_in_user_agent'] = $record->clock_in_user_agent;
            $data['clock_out_ip'] = $record->clock_out_ip;
            $data['clock_out_user_agent'] = $record->clock_out_user_agent;
            $data['corrections'] = $this->whenLoaded('corrections', fn () => $record->corrections
                ->map(fn ($correction) => [
                    'id' => $correction->id,
                    'corrected_by' => $correction->corrected_by,
                    'corrector' => $correction->relationLoaded('corrector') && $correction->corrector ? [
                        'id' => $correction->corrector->id,
                        'name' => $correction->corrector->name,
                        'username' => $correction->corrector->username,
                        'role' => $correction->corrector->role,
                    ] : null,
                    'original_clock_in_at' => self::iso($correction->original_clock_in_at),
                    'corrected_clock_in_at' => self::iso($correction->corrected_clock_in_at),
                    'original_clock_out_at' => self::iso($correction->original_clock_out_at),
                    'corrected_clock_out_at' => self::iso($correction->corrected_clock_out_at),
                    'reason' => $correction->reason,
                    'created_at' => $correction->created_at?->toISOString(),
                ])->values()->all());
        }

        return $data;
    }

    /** Stored timestamps are UTC wall times; render them as UTC ISO 8601. */
    public static function iso(?CarbonInterface $time): ?string
    {
        return AttendanceRecord::utcTime($time)?->toISOString();
    }

    public static function localDateTime(?CarbonInterface $time): ?string
    {
        return AttendanceRecord::shopTime($time)?->format('Y-m-d H:i:s');
    }

    public static function localTime(?CarbonInterface $time): ?string
    {
        return AttendanceRecord::shopTime($time)?->format('H:i');
    }
}
