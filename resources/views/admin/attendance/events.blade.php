@component('components.layouts.app')
@section('title', __('Attendance events'))

<div class="mx-auto max-w-6xl p-4 sm:p-6">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Attendance events</h1>
    <p class="mb-6 text-sm text-neutral-500">
        Every clock attempt and admin change, including blocked attempts that never became a record.
        All times are 24-hour format.
    </p>

    <form method="GET" action="{{ route('admin.attendance.events.index') }}"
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
            <label for="event_type" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Event</label>
            <select name="event_type" id="event_type" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                <option value="">All events</option>
                @foreach (\App\Models\AttendanceEvent::TYPE_LABELS as $type => $label)
                    <option value="{{ $type }}" @selected(($filters['event_type'] ?? '') === $type)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="result" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Result</label>
            <select name="result" id="result" class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                <option value="">All results</option>
                <option value="success" @selected(($filters['result'] ?? '') === 'success')>Success</option>
                <option value="blocked" @selected(($filters['result'] ?? '') === 'blocked')>Blocked</option>
                <option value="flagged" @selected(($filters['result'] ?? '') === 'flagged')>Flagged</option>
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
        <div class="flex items-end gap-2">
            <button type="submit" class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">Filter</button>
            <a href="{{ route('admin.attendance.events.index') }}" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">Reset</a>
        </div>
    </form>

    <div class="overflow-auto rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900" style="max-height: 75vh;">
        <table class="w-full min-w-[980px] text-left text-sm">
            <thead class="sticky top-0 bg-white dark:bg-neutral-900" style="z-index: 20;">
                <tr class="border-b border-neutral-200 text-xs text-neutral-500 dark:border-neutral-700">
                    <th class="sticky left-0 bg-white px-4 py-3 font-medium dark:bg-neutral-900" style="z-index: 30;">Time</th>
                    <th class="px-4 py-3 font-medium">Employee</th>
                    <th class="px-4 py-3 font-medium">Event</th>
                    <th class="px-4 py-3 font-medium">Result</th>
                    <th class="px-4 py-3 font-medium">Reason</th>
                    <th class="px-4 py-3 font-medium">Location</th>
                    <th class="px-4 py-3 font-medium">Distance</th>
                    <th class="px-4 py-3 font-medium">GPS accuracy</th>
                    <th class="px-4 py-3 font-medium">IP / device</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($events as $event)
                    <tr class="align-top">
                        <td class="sticky left-0 whitespace-nowrap bg-white px-4 py-3 text-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            {{ $event->shopTime()?->format('Y-m-d H:i:s') }}
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $event->user?->name ?? '-' }}</p>
                            @if ($event->actor && $event->actor_id !== $event->user_id)
                                <p class="text-xs text-neutral-500">by {{ $event->actor->name }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $event->typeLabel() }}</td>
                        <td class="px-4 py-3">
                            @if ($event->result === 'blocked')
                                <span class="rounded-full bg-red-600 px-2 py-1 text-xs font-semibold text-white">Blocked</span>
                            @elseif ($event->result === 'flagged')
                                <span class="rounded-full bg-red-100 px-2 py-1 text-xs font-semibold text-red-700 dark:bg-red-950 dark:text-red-300">Flagged</span>
                            @else
                                <span class="rounded-full bg-emerald-100 px-2 py-1 text-xs font-semibold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">Success</span>
                            @endif
                        </td>
                        <td class="max-w-xs px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $event->reason ?? '-' }}</td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $event->location?->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $event->distance_meters !== null ? round($event->distance_meters).'m' : '-' }}</td>
                        <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">{{ $event->accuracy_meters !== null ? round($event->accuracy_meters).'m' : '-' }}</td>
                        <td class="max-w-[220px] px-4 py-3 text-xs text-neutral-500">
                            <span class="block">{{ $event->ip_address ?? '-' }}</span>
                            <span class="block truncate" title="{{ $event->user_agent }}">{{ $event->user_agent ?? '-' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-neutral-500">No attendance events match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $events->links() }}
    </div>
</div>
@endcomponent
