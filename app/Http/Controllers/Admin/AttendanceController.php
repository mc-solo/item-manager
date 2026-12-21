<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLocation;
use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(private readonly AttendanceService $attendance) {}

    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $today = now(AttendanceRecord::TIMEZONE)->toDateString();

        $todayRecords = AttendanceRecord::query()
            ->whereDate('attendance_date', $today)
            ->get();

        // Employees expected to clock in are the ones holding the
        // use_attendance toggle, whatever their role.
        $expectedUsers = User::query()->orderBy('name')->get()
            ->filter(fn (User $user) => $user->canUseAttendance());

        $summary = [
            'expected' => $expectedUsers->count(),
            'clocked_in' => $todayRecords->whereNull('clock_out_at')->pluck('user_id')->unique()->count(),
            'clocked_out' => $todayRecords->whereNotNull('clock_out_at')->pluck('user_id')->unique()->count(),
            'not_yet_in' => $expectedUsers
                ->reject(fn (User $user) => $todayRecords->contains('user_id', $user->id))
                ->count(),
            'flagged' => $todayRecords->filter(fn (AttendanceRecord $record) => $record->hasFlags())->count(),
        ];

        $records = $this->filteredQuery($filters)
            ->with(['user', 'location', 'corrections.corrector'])
            ->latest('clock_in_at')
            ->paginate(25)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get();
        $locations = AttendanceLocation::query()->orderBy('name')->get();
        $hasActiveLocation = AttendanceLocation::active()->exists();

        return view('admin.attendance.index', compact(
            'records',
            'users',
            'locations',
            'filters',
            'summary',
            'today',
            'hasActiveLocation',
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $records = $this->filteredQuery($filters)
            ->with(['user', 'location'])
            ->latest('clock_in_at')
            ->get();

        $filename = 'attendance-'.now(AttendanceRecord::TIMEZONE)->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($records) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'Employee', 'Role', 'Date', 'Location', 'Clock in', 'Clock out',
                'Duration', 'Status', 'Flags',
                'Clock in distance (m)', 'Clock in accuracy (m)',
                'Clock out distance (m)', 'Clock out accuracy (m)',
            ]);

            foreach ($records as $record) {
                fputcsv($out, [
                    $record->user?->name,
                    $record->user ? User::roleLabel($record->user->role) : null,
                    $record->attendance_date->format('Y-m-d'),
                    $record->location?->name,
                    $record->clockInShopTime()?->format('Y-m-d H:i:s'),
                    $record->clockOutShopTime()?->format('Y-m-d H:i:s'),
                    AttendanceRecord::formatMinutes($record->duration_minutes),
                    $record->statusLabel(),
                    implode('; ', $record->flagLabels()),
                    $record->clock_in_distance_meters,
                    $record->clock_in_accuracy_meters,
                    $record->clock_out_distance_meters,
                    $record->clock_out_accuracy_meters,
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function correct(Request $request, AttendanceRecord $record): RedirectResponse
    {
        // The route gate already checks manage-attendance; authorize
        // again so a direct request can never slip through.
        Gate::authorize('manage-attendance');

        $validated = $request->validate([
            'clock_in_at' => ['required', 'date'],
            'clock_out_at' => ['nullable', 'date'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->attendance->correct(
            $record,
            $request->user(),
            $validated['clock_in_at'],
            $validated['clock_out_at'] ?? null,
            $validated['reason'],
        );

        return redirect()->back()->with('success', 'Attendance record corrected.');
    }

    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'role' => ['nullable', Rule::in(User::ROLES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(['open', 'closed', 'flagged'])],
        ]);
    }

    private function filteredQuery(array $filters): Builder
    {
        return AttendanceRecord::query()
            ->when($filters['user_id'] ?? null, fn (Builder $query, $userId) => $query->where('user_id', $userId))
            ->when($filters['role'] ?? null, fn (Builder $query, $role) => $query->whereHas(
                'user',
                fn (Builder $userQuery) => $userQuery->where('role', $role),
            ))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->whereDate('attendance_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->whereDate('attendance_date', '<=', $date))
            ->when(($filters['status'] ?? null) === 'open', fn (Builder $query) => $query->whereNull('clock_out_at'))
            ->when(($filters['status'] ?? null) === 'closed', fn (Builder $query) => $query->whereNotNull('clock_out_at'))
            ->when(($filters['status'] ?? null) === 'flagged', fn (Builder $query) => $query
                ->whereNotNull('flags')
                ->where('flags', '!=', '[]'));
    }
}
