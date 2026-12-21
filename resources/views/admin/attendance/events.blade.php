@component('components.layouts.app')
@section('title', __('Attendance events'))

@php
    $hasActiveFilters = collect($filters ?? [])->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
@endphp

<div class="att-page max-w-6xl">
    <h1 class="att-title">Attendance events</h1>
    <p class="att-subtitle mb-5">
        Every clock attempt and admin change, including blocked attempts that never became a record.
        All times are 24-hour format.
    </p>

    <details class="att-card mb-4 p-0" data-att-filters @if ($hasActiveFilters) open @endif>
        <summary class="att-summary px-4">
            <span>
                Filters
                @if ($hasActiveFilters)
                    <span class="att-badge att-badge-muted ml-1">Active</span>
                @endif
            </span>
            <span class="att-chevron" aria-hidden="true">&#9662;</span>
        </summary>
        <form method="GET" action="{{ route('admin.attendance.events.index') }}"
            class="grid grid-cols-2 gap-3 px-4 pb-4 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1.2fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
            <div class="col-span-2 min-w-0 lg:col-span-1">
                <label for="user_id" class="att-label">Employee</label>
                <select name="user_id" id="user_id" class="att-input">
                    <option value="">All employees</option>
                    @foreach ($users as $filterUser)
                        <option value="{{ $filterUser->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $filterUser->id)>{{ $filterUser->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="event_type" class="att-label">Event</label>
                <select name="event_type" id="event_type" class="att-input">
                    <option value="">All events</option>
                    @foreach (\App\Models\AttendanceEvent::TYPE_LABELS as $type => $label)
                        <option value="{{ $type }}" @selected(($filters['event_type'] ?? '') === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="result" class="att-label">Result</label>
                <select name="result" id="result" class="att-input">
                    <option value="">All results</option>
                    <option value="success" @selected(($filters['result'] ?? '') === 'success')>Success</option>
                    <option value="blocked" @selected(($filters['result'] ?? '') === 'blocked')>Blocked</option>
                    <option value="flagged" @selected(($filters['result'] ?? '') === 'flagged')>Flagged</option>
                </select>
            </div>
            <div class="min-w-0">
                <label for="date_from" class="att-label">From</label>
                <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}" class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="min-w-0">
                <label for="date_to" class="att-label">To</label>
                <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}" class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="col-span-2 grid grid-cols-2 gap-2 lg:col-span-1 lg:flex lg:items-end">
                <button type="submit" class="att-btn att-btn-primary w-full lg:w-auto">Filter</button>
                <a href="{{ route('admin.attendance.events.index') }}" class="att-btn att-btn-secondary w-full lg:w-auto">Reset</a>
            </div>
        </form>
    </details>

    {{-- Phone: one clean card per event, no horizontal scrolling. --}}
    <div class="grid gap-3 lg:hidden">
        @forelse ($events as $event)
            <article class="att-card p-3.5">
                <div class="flex items-start justify-between gap-x-3 gap-y-2">
                    <p class="min-w-0 font-semibold break-words text-neutral-900 dark:text-neutral-100">{{ $event->typeLabel() }}</p>
                    @if ($event->result === 'blocked')
                        <span class="att-badge att-badge-late shrink-0">Blocked</span>
                    @elseif ($event->result === 'flagged')
                        <span class="att-badge shrink-0 bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300">Flagged</span>
                    @else
                        <span class="att-badge att-badge-ontime shrink-0">Success</span>
                    @endif
                </div>
                <p class="mt-0.5 text-xs break-words text-neutral-500 tabular-nums dark:text-neutral-400">
                    {{ $event->shopTime()?->format('Y-m-d H:i:s') }}
                    &middot; {{ $event->user?->name ?? '-' }}
                    @if ($event->actor && $event->actor_id !== $event->user_id)
                        &middot; by {{ $event->actor->name }}
                    @endif
                </p>

                @if ($event->reason)
                    <p class="mt-2 text-[13px] leading-relaxed break-words text-neutral-700 dark:text-neutral-200">{{ $event->reason }}</p>
                @endif

                <dl class="mt-3 grid grid-cols-3 gap-2">
                    <div class="min-w-0 rounded-lg bg-neutral-50 p-1.5 sm:p-2 dark:bg-neutral-800">
                        <dt class="att-stat-label">Location</dt>
                        <dd class="att-stat-value text-[13px]">{{ $event->location?->name ?? '-' }}</dd>
                    </div>
                    <div class="min-w-0 rounded-lg bg-neutral-50 p-1.5 sm:p-2 dark:bg-neutral-800">
                        <dt class="att-stat-label">Distance</dt>
                        <dd class="att-stat-value">{{ $event->distance_meters !== null ? round($event->distance_meters).'m' : '-' }}</dd>
                    </div>
                    <div class="min-w-0 rounded-lg bg-neutral-50 p-1.5 sm:p-2 dark:bg-neutral-800">
                        <dt class="att-stat-label">GPS accuracy</dt>
                        <dd class="att-stat-value">{{ $event->accuracy_meters !== null ? round($event->accuracy_meters).'m' : '-' }}</dd>
                    </div>
                </dl>

                <p class="mt-2 text-xs leading-relaxed break-words text-neutral-500 dark:text-neutral-400">
                    {{ $event->ip_address ?? '-' }}
                    @if ($event->user_agent)
                        &middot; {{ $event->user_agent }}
                    @endif
                </p>
            </article>
        @empty
            <div class="att-card py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
                No attendance events match these filters.
            </div>
        @endforelse
    </div>

    {{-- Desktop: full table inside its own horizontal scroll wrapper. --}}
    <div class="hidden overflow-x-auto rounded-xl border border-neutral-200 bg-white shadow-sm lg:block dark:border-neutral-700 dark:bg-neutral-900">
        <table class="w-full min-w-[920px] text-left text-[13px] leading-snug">
            <thead>
                <tr class="border-b border-neutral-200 bg-neutral-50 text-[11px] tracking-wide text-neutral-500 uppercase dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400">
                    <th class="w-[132px] px-2.5 py-2.5 font-medium">Time</th>
                    <th class="w-[118px] px-2.5 py-2.5 font-medium">Employee</th>
                    <th class="w-[104px] px-2.5 py-2.5 font-medium">Event</th>
                    <th class="w-[84px] px-2.5 py-2.5 font-medium">Result</th>
                    <th class="px-2.5 py-2.5 font-medium">Reason</th>
                    <th class="w-[112px] px-2.5 py-2.5 font-medium">Location</th>
                    <th class="w-[104px] px-2.5 py-2.5 font-medium">Distance / GPS</th>
                    <th class="w-[172px] px-2.5 py-2.5 font-medium">IP / device</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($events as $event)
                    <tr class="align-top">
                        <td class="px-2.5 py-2.5 whitespace-nowrap text-neutral-700 tabular-nums dark:text-neutral-200">{{ $event->shopTime()?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-2.5 py-2.5">
                            <p class="font-medium break-words text-neutral-900 dark:text-neutral-100">{{ $event->user?->name ?? '-' }}</p>
                            @if ($event->actor && $event->actor_id !== $event->user_id)
                                <p class="text-xs break-words text-neutral-500 dark:text-neutral-400">by {{ $event->actor->name }}</p>
                            @endif
                        </td>
                        <td class="px-2.5 py-2.5 break-words text-neutral-700 dark:text-neutral-200">{{ $event->typeLabel() }}</td>
                        <td class="px-2.5 py-2.5">
                            @if ($event->result === 'blocked')
                                <span class="att-badge att-badge-late">Blocked</span>
                            @elseif ($event->result === 'flagged')
                                <span class="att-badge bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300">Flagged</span>
                            @else
                                <span class="att-badge att-badge-ontime">Success</span>
                            @endif
                        </td>
                        <td class="px-2.5 py-2.5 break-words text-neutral-700 dark:text-neutral-200">{{ $event->reason ?? '-' }}</td>
                        <td class="px-2.5 py-2.5 break-words text-neutral-700 dark:text-neutral-200">{{ $event->location?->name ?? '-' }}</td>
                        <td class="px-2.5 py-2.5 whitespace-nowrap text-neutral-700 tabular-nums dark:text-neutral-200">
                            {{ $event->distance_meters !== null ? round($event->distance_meters).'m' : '-' }}
                            <span class="text-neutral-500 dark:text-neutral-400">/ {{ $event->accuracy_meters !== null ? round($event->accuracy_meters).'m' : '-' }}</span>
                        </td>
                        <td class="max-w-[172px] px-2.5 py-2.5 text-xs text-neutral-500 dark:text-neutral-400">
                            <span class="block break-all">{{ $event->ip_address ?? '-' }}</span>
                            <span class="block truncate" title="{{ $event->user_agent }}">{{ $event->user_agent ?? '-' }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-neutral-500 dark:text-neutral-400">No attendance events match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="att-pagination">
        {{ $events->links() }}
    </div>
</div>

<script>
    // Filters start collapsed on phones and open on desktop.
    if (window.matchMedia('(min-width: 1024px)').matches) {
        document.querySelectorAll('[data-att-filters]').forEach(function (panel) { panel.open = true; });
    }
</script>
@endcomponent
