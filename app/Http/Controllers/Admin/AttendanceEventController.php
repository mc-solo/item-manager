<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendanceEventController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
            'event_type' => ['nullable', Rule::in(array_keys(AttendanceEvent::TYPE_LABELS))],
            'result' => ['nullable', Rule::in([
                AttendanceEvent::RESULT_SUCCESS,
                AttendanceEvent::RESULT_BLOCKED,
                AttendanceEvent::RESULT_FLAGGED,
            ])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $events = AttendanceEvent::query()
            ->with(['user', 'actor', 'location'])
            ->when($filters['user_id'] ?? null, fn (Builder $query, $userId) => $query->where('user_id', $userId))
            ->when($filters['event_type'] ?? null, fn (Builder $query, $type) => $query->where('event_type', $type))
            ->when($filters['result'] ?? null, fn (Builder $query, $result) => $query->where('result', $result))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $users = User::query()->orderBy('name')->get();

        return view('admin.attendance.events', compact('events', 'users', 'filters'));
    }
}
