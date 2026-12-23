<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Http\Resources\Api\V1\AttendanceRecordResource;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;

/**
 * Shared helpers for the employee and admin attendance API
 * controllers, so permission, pagination and record-filter
 * behaviour cannot drift between them.
 */
trait HandlesAttendanceApi
{
    /** Record status filter values, including the web report names. */
    protected function attendanceStatusValues(): array
    {
        return ['open', 'closed', 'clocked_in', 'clocked_out', 'flagged', 'late', 'on_lunch', 'lunch_late'];
    }

    protected function requireAttendancePermission(Request $request, string $permission, string $message): void
    {
        if (! $request->user()?->hasPermission($permission)) {
            abort(403, $message);
        }
    }

    protected function attendancePerPage(Request $request, int $default): int
    {
        $perPage = (int) $request->input('per_page', $default);

        return max(1, min($perPage, 100));
    }

    protected function attendancePaginationMeta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ];
    }

    /**
     * Date and status filters shared by own history and the admin
     * report. Dates are shop-timezone attendance dates.
     */
    protected function applyAttendanceRecordFilters(Builder|Relation $query, array $filters): Builder|Relation
    {
        return $query
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('attendance_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('attendance_date', '<=', $date))
            ->when(in_array($filters['status'] ?? null, ['open', 'clocked_in'], true),
                fn ($query) => $query->whereNull('clock_out_at'))
            ->when(in_array($filters['status'] ?? null, ['closed', 'clocked_out'], true),
                fn ($query) => $query->whereNotNull('clock_out_at'))
            ->when(($filters['status'] ?? null) === 'flagged' || filter_var($filters['flagged'] ?? false, FILTER_VALIDATE_BOOLEAN),
                fn ($query) => $query->whereNotNull('flags')->where('flags', '!=', '[]'))
            ->when(($filters['status'] ?? null) === 'late',
                fn ($query) => $query->where('late_minutes', '>', 0))
            ->when(($filters['status'] ?? null) === 'on_lunch',
                fn ($query) => $query->whereNull('clock_out_at')
                    ->whereNotNull('lunch_out_at')->whereNull('lunch_in_at'))
            ->when(($filters['status'] ?? null) === 'lunch_late',
                fn ($query) => $query->where('lunch_late_minutes', '>', 0));
    }

    protected function attendanceRecordPayload($record, Request $request, bool $adminEvidence = false): array
    {
        return (new AttendanceRecordResource($record, $adminEvidence))->toArray($request);
    }

    protected function attendanceRecordList(LengthAwarePaginator $paginator, Request $request, bool $adminEvidence = false): array
    {
        return $paginator->getCollection()
            ->map(fn ($record) => $this->attendanceRecordPayload($record, $request, $adminEvidence))
            ->values()
            ->all();
    }

    protected function attendanceEmployeeSummary(?User $user): ?array
    {
        return $user ? [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
        ] : null;
    }
}
