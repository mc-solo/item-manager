<?php

namespace App\Http\Resources\Api\V1;

use App\Models\AttendanceRecord;
use App\Models\AttendanceSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceScheduleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $days = $this->workingDays();

        return [
            'working_days' => $days,
            'working_day_labels' => collect($days)
                ->map(fn (int $day) => AttendanceSetting::DAY_LABELS[$day] ?? (string) $day)
                ->values()
                ->all(),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'late_grace_minutes' => (int) $this->late_grace_minutes,
            'lunch_allowed_minutes' => (int) ($this->lunch_allowed_minutes
                ?? AttendanceSetting::DEFAULT_LUNCH_ALLOWED_MINUTES),
            'timezone' => AttendanceRecord::TIMEZONE,
            'label' => $this->scheduleLabel(),
            'is_working_day_today' => $this->isWorkingDay(now(AttendanceRecord::TIMEZONE)),
        ];
    }
}
