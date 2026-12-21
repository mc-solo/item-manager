<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Admin-only audit event shape. Includes the evidence fields
 * (coordinates, IP, user agent) that employee responses never carry.
 */
class AttendanceEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $event = $this->resource;

        return [
            'id' => $event->id,
            'user_id' => $event->user_id,
            'employee_id' => $event->user_id,
            'employee' => $this->whenLoaded('user', fn () => $event->user ? [
                'id' => $event->user->id,
                'name' => $event->user->name,
                'username' => $event->user->username,
                'role' => $event->user->role,
            ] : null),
            'actor_id' => $event->actor_id,
            'actor' => $this->whenLoaded('actor', fn () => $event->actor ? [
                'id' => $event->actor->id,
                'name' => $event->actor->name,
                'username' => $event->actor->username,
                'role' => $event->actor->role,
            ] : null),
            'attendance_record_id' => $event->attendance_record_id,
            'attendance_location_id' => $event->attendance_location_id,
            'location' => $this->whenLoaded('location', fn () => $event->location
                ? (new AttendanceLocationResource($event->location))->toArray($request)
                : null),
            'event_type' => $event->event_type,
            'event_type_label' => $event->typeLabel(),
            'result' => $event->result,
            'reason' => $event->reason,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'accuracy_meters' => $event->accuracy_meters,
            'distance_meters' => $event->distance_meters,
            'ip_address' => $event->ip_address,
            'user_agent' => $event->user_agent,
            'metadata' => $event->metadata,
            'created_at' => AttendanceRecordResource::iso($event->created_at),
            'local_datetime' => AttendanceRecordResource::localDateTime($event->created_at),
            'local_time' => AttendanceRecordResource::localTime($event->created_at),
        ];
    }
}
