@component('components.layouts.app')
@section('title', __('Attendance report'))

<div class="mx-auto max-w-6xl p-4 sm:p-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Attendance report</h1>
            <p class="text-sm text-neutral-500">Today and history for every employee. Shift, late and salary rules are not applied yet.</p>
        </div>
        <a href="{{ route('admin.attendance.export', request()->query()) }}"
            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
            Export CSV
        </a>
    </div>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-900 bg-neutral-900 px-3 py-2 text-sm text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900">{{ $errors->first() }}</div>
    @endif

    @if (! $hasActiveLocation)
        <div class="mb-6 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-3 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
            No active attendance location yet, so employees cannot clock in.
            @can('manage-attendance')
                <a href="{{ route('admin.attendance.locations.index') }}" class="font-semibold underline">Set up a location</a>
            @endcan
        </div>
    @endif

    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-5">
        @foreach ([
            'Expected today' => $summary['expected'],
            'Clocked in now' => $summary['clocked_in'],
            'Clocked out' => $summary['clocked_out'],
            'Not yet in' => $summary['not_yet_in'],
            'Flagged today' => $summary['flagged'],
        ] as $label => $value)
            <div class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <p class="text-xs text-neutral-500">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.attendance.index') }}"
        class="mb-6 grid grid-cols-1 gap-3 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-6 dark:border-neutral-700 dark:bg-neutral-900">
        <div>
            <label for="user_id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Employee</label>
            <select name="user_id" id="user_id" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                <option value="">All employees</option>
                @foreach ($users as $filterUser)
                    <option value="{{ $filterUser->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $filterUser->id)>{{ $filterUser->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="role" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Role</label>
            <select name="role" id="role" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                <option value="">All roles</option>
                @foreach (\App\Models\User::ROLES as $role)
                    <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ \App\Models\User::roleLabel($role) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="date_from" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">From</label>
            <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}"
                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
        </div>
        <div>
            <label for="date_to" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">To</label>
            <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}"
                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
        </div>
        <div>
            <label for="status" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Status</label>
            <select name="status" id="status" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                <option value="">All</option>
                <option value="open" @selected(($filters['status'] ?? '') === 'open')>Clocked in</option>
                <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Clocked out</option>
                <option value="flagged" @selected(($filters['status'] ?? '') === 'flagged')>Flagged</option>
            </select>
        </div>
        <div class="flex items-end gap-2">
            <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">Filter</button>
            <a href="{{ route('admin.attendance.index') }}" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">Reset</a>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead>
                <tr class="border-b border-neutral-200 text-xs text-neutral-500 dark:border-neutral-700">
                    <th class="px-4 py-3 font-medium">Employee</th>
                    <th class="px-4 py-3 font-medium">Date</th>
                    <th class="px-4 py-3 font-medium">Clock in</th>
                    <th class="px-4 py-3 font-medium">Clock out</th>
                    <th class="px-4 py-3 font-medium">Duration</th>
                    <th class="px-4 py-3 font-medium">Location</th>
                    <th class="px-4 py-3 font-medium">Flags</th>
                    @can('manage-attendance')
                        <th class="px-4 py-3 font-medium">Correct</th>
                    @endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($records as $record)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $record->user?->name }}</p>
                            <p class="text-xs text-neutral-500">{{ $record->user ? \App\Models\User::roleLabel($record->user->role) : '' }}</p>
                        </td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $record->attendance_date->format('Y-m-d') }}</td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">
                            {{ $record->clockInShopTime()->format('H:i') }}
                            @if ($record->clock_in_distance_meters !== null)
                                <span class="block text-xs text-neutral-500">{{ round($record->clock_in_distance_meters) }}m away, accuracy {{ $record->clock_in_accuracy_meters !== null ? round($record->clock_in_accuracy_meters).'m' : '-' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">
                            @if ($record->clock_out_at)
                                {{ $record->clockOutShopTime()->format('H:i') }}
                                @if ($record->clock_out_distance_meters !== null)
                                    <span class="block text-xs text-neutral-500">{{ round($record->clock_out_distance_meters) }}m away</span>
                                @endif
                            @else
                                <span class="rounded-full border border-neutral-300 px-2 py-1 text-xs font-medium dark:border-neutral-700">Clocked in</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ \App\Models\AttendanceRecord::formatMinutes($record->duration_minutes ?? $record->workedMinutes()) }}</td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $record->location?->name ?? '-' }}</td>
                        <td class="px-4 py-3">
                            @forelse ($record->flagLabels() as $flagLabel)
                                <span class="mb-1 inline-block rounded-full bg-neutral-900 px-2 py-1 text-xs font-medium text-white dark:bg-neutral-100 dark:text-neutral-900">{{ $flagLabel }}</span>
                            @empty
                                <span class="text-neutral-500">-</span>
                            @endforelse
                            @if ($record->corrections->isNotEmpty())
                                <span class="block text-xs text-neutral-500">Corrected {{ $record->corrections->count() }} time(s)</span>
                            @endif
                        </td>
                        @can('manage-attendance')
                            <td class="px-4 py-3">
                                <details>
                                    <summary class="cursor-pointer font-medium text-neutral-700 dark:text-neutral-200">Correct</summary>
                                    <form method="POST" action="{{ route('admin.attendance.records.correct', $record) }}" class="mt-3 grid w-64 gap-3">
                                        @csrf
                                        @method('PUT')
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-200">Clock in</label>
                                            <input type="datetime-local" name="clock_in_at" required
                                                value="{{ $record->clockInShopTime()->format('Y-m-d\TH:i') }}"
                                                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-200">Clock out</label>
                                            <input type="datetime-local" name="clock_out_at"
                                                value="{{ $record->clockOutShopTime()?->format('Y-m-d\TH:i') }}"
                                                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-neutral-700 dark:text-neutral-200">Reason</label>
                                            <input type="text" name="reason" required maxlength="255" placeholder="Why is this being corrected?"
                                                class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                        </div>
                                        <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                                            Save correction
                                        </button>
                                    </form>
                                    @if ($record->corrections->isNotEmpty())
                                        <div class="mt-3 w-64 text-xs text-neutral-500">
                                            @foreach ($record->corrections as $correction)
                                                <p class="py-1">
                                                    {{ \App\Models\AttendanceRecord::shopTime($correction->created_at)->format('Y-m-d H:i') }}
                                                    by {{ $correction->corrector?->name }}: {{ $correction->reason }}
                                                    (was {{ \App\Models\AttendanceRecord::shopTime($correction->original_clock_in_at)->format('H:i') }}
                                                    to {{ $correction->original_clock_out_at ? \App\Models\AttendanceRecord::shopTime($correction->original_clock_out_at)->format('H:i') : 'open' }})
                                                </p>
                                            @endforeach
                                        </div>
                                    @endif
                                </details>
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-neutral-500">No attendance records match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $records->links() }}
    </div>
</div>
@endcomponent
