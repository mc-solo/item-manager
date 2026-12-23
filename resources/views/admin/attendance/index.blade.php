@component('components.layouts.app')
@section('title', __('Attendance report'))

@php
    $hasActiveFilters = collect($filters ?? [])->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty();
@endphp

<div class="att-page max-w-6xl">
    <div class="mb-5">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2">
            <h1 class="att-title">Attendance report</h1>
            <a href="{{ route('admin.attendance.export', request()->query()) }}"
                class="att-btn att-btn-secondary shrink-0 px-3">
                Export CSV
            </a>
        </div>
        <p class="att-subtitle">
            Today and history for every employee. Schedule: {{ $setting->scheduleLabel() }},
            late grace {{ $setting->late_grace_minutes }} minutes,
            lunch allowed {{ $setting->lunch_allowed_minutes ?? 60 }} minutes.
            All times are 24-hour format. Worked time is net of lunch. Salary rules are not applied.
        </p>
    </div>

    @if (session('success'))
        <div class="att-alert att-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="att-alert att-alert-error">{{ $errors->first() }}</div>
    @endif

    @if (! $hasActiveLocation)
        <div class="att-alert att-alert-neutral">
            No active attendance location yet, so employees cannot clock in.
            @can('manage-attendance')
                <a href="{{ route('admin.attendance.locations.index') }}" class="font-semibold underline">Set up a location</a>
            @endcan
        </div>
    @endif

    @if (! $isWorkingDay)
        <div class="att-alert att-alert-neutral">
            Today is a non-working day. Clock ins today are flagged for review, and nobody counts as absent.
        </div>
    @endif

    <div class="mb-4 grid grid-cols-2 gap-2 sm:grid-cols-4 sm:gap-3 lg:grid-cols-8">
        @foreach ([
            'Expected today' => $summary['expected'],
            'Clocked in now' => $summary['clocked_in'],
            'Clocked out' => $summary['clocked_out'],
            'Absent / not yet in' => $summary['not_yet_in'],
            'Late today' => $summary['late'],
            'On lunch now' => $summary['on_lunch'] ?? 0,
            'Back from lunch late' => $summary['lunch_late'] ?? 0,
            'Flagged today' => $summary['flagged'],
        ] as $label => $value)
            <div class="min-w-0 rounded-xl border border-neutral-200 bg-white p-3 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                <p class="text-[11px] leading-tight font-medium text-neutral-500 dark:text-neutral-400">{{ $label }}</p>
                <p class="mt-1 text-xl font-bold tabular-nums sm:text-2xl {{ in_array($label, ['Late today', 'Back from lunch late'], true) && $value > 0 ? 'text-red-600 dark:text-red-400' : 'text-neutral-900 dark:text-neutral-100' }}">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    @if ($isWorkingDay && $absentToday->isNotEmpty())
        <div class="att-card mb-4 p-3 sm:p-4">
            <h2 class="mb-1 text-sm font-semibold text-neutral-900 dark:text-neutral-100">Absent / not yet in today</h2>
            <p class="text-sm leading-relaxed break-words text-neutral-500 dark:text-neutral-400">{{ $absentToday->pluck('name')->implode(', ') }}</p>
        </div>
    @endif

    @if (($onLunchToday ?? collect())->isNotEmpty() || ($lateBackToday ?? collect())->isNotEmpty())
        <div class="att-card mb-4 p-3 sm:p-4">
            <h2 class="mb-2 text-sm font-semibold text-neutral-900 dark:text-neutral-100">Lunch today</h2>
            <div class="grid gap-2">
                @foreach ($onLunchToday as $lunchRecord)
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm leading-relaxed break-words text-neutral-700 tabular-nums dark:text-neutral-200">
                        <span class="font-medium">{{ $lunchRecord->user?->name }}</span>
                        <span>on lunch since {{ $lunchRecord->lunchOutShopTime()->format('H:i') }},
                            expected back {{ $lunchRecord->expectedLunchReturnShopTime()->format('H:i') }}
                            ({{ \App\Models\AttendanceRecord::formatMinutes($lunchRecord->lunchMinutesSoFar()) }} so far)</span>
                        @if ($lunchRecord->lunchOverdueMinutes() > 0)
                            <span class="att-badge att-badge-late">{{ $lunchRecord->lunchOverdueMinutes() }}m over lunch</span>
                        @endif
                    </p>
                @endforeach
                @foreach ($lateBackToday as $lunchRecord)
                    <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm leading-relaxed break-words text-neutral-700 tabular-nums dark:text-neutral-200">
                        <span class="font-medium">{{ $lunchRecord->user?->name }}</span>
                        <span>lunch {{ $lunchRecord->lunchOutShopTime()->format('H:i') }} to {{ $lunchRecord->lunchInShopTime()->format('H:i') }}
                            ({{ \App\Models\AttendanceRecord::formatMinutes($lunchRecord->lunch_duration_minutes) }},
                            allowed {{ $lunchRecord->lunchAllowedMinutes() }}m)</span>
                        <span class="att-badge att-badge-late">Back from lunch {{ $lunchRecord->lunch_late_minutes }}m late</span>
                    </p>
                @endforeach
            </div>
        </div>
    @endif

    @if ($absentForDate !== null)
        <div class="att-card mb-4 p-3 sm:p-4">
            <h2 class="mb-1 text-sm font-semibold text-neutral-900 dark:text-neutral-100">Absent on {{ $absentDate }}</h2>
            @if ($absentForDate->isEmpty())
                <p class="text-sm leading-relaxed text-neutral-500 dark:text-neutral-400">Nobody absent, or it was a non-working day. Past absence uses the current schedule as the best available basis.</p>
            @else
                <p class="text-sm leading-relaxed break-words text-neutral-500 dark:text-neutral-400">{{ $absentForDate->pluck('name')->implode(', ') }}</p>
                <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">Past absence uses the current schedule as the best available basis.</p>
            @endif
        </div>
    @endif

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
        <form method="GET" action="{{ route('admin.attendance.index') }}"
            class="grid grid-cols-2 gap-3 px-4 pb-4 lg:grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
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
                <label for="role" class="att-label">Role</label>
                <select name="role" id="role" class="att-input">
                    <option value="">All roles</option>
                    @foreach (\App\Models\User::ROLES as $role)
                        <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ \App\Models\User::roleLabel($role) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="status" class="att-label">Status</label>
                <select name="status" id="status" class="att-input">
                    <option value="">All</option>
                    <option value="open" @selected(($filters['status'] ?? '') === 'open')>Clocked in</option>
                    <option value="closed" @selected(($filters['status'] ?? '') === 'closed')>Clocked out</option>
                    <option value="flagged" @selected(($filters['status'] ?? '') === 'flagged')>Flagged</option>
                    <option value="late" @selected(($filters['status'] ?? '') === 'late')>Late</option>
                    <option value="on_lunch" @selected(($filters['status'] ?? '') === 'on_lunch')>On lunch</option>
                    <option value="lunch_late" @selected(($filters['status'] ?? '') === 'lunch_late')>Back from lunch late</option>
                </select>
            </div>
            <div class="min-w-0">
                <label for="date_from" class="att-label">From</label>
                <input type="date" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}"
                    class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="min-w-0">
                <label for="date_to" class="att-label">To</label>
                <input type="date" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}"
                    class="att-input px-1.5 text-sm sm:px-2">
            </div>
            <div class="col-span-2 grid grid-cols-2 gap-2 lg:col-span-1 lg:flex lg:items-end">
                <button type="submit" class="att-btn att-btn-primary w-full lg:w-auto">Filter</button>
                <a href="{{ route('admin.attendance.index') }}" class="att-btn att-btn-secondary w-full lg:w-auto">Reset</a>
            </div>
        </form>
    </details>

    {{-- Phone: one clean card per record, no horizontal scrolling. --}}
    <div class="grid gap-3 lg:hidden">
        @forelse ($records as $record)
            <article class="att-card p-3.5">
                <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                    <div class="min-w-0">
                        <p class="font-semibold break-words text-neutral-900 dark:text-neutral-100">{{ $record->user?->name }}</p>
                        <p class="text-xs break-words text-neutral-500 dark:text-neutral-400">{{ $record->user ? \App\Models\User::roleLabel($record->user->role) : '' }}</p>
                    </div>
                    <span class="flex shrink-0 flex-wrap justify-end gap-1.5">
                        @if (($record->late_minutes ?? 0) > 0)
                            <span class="att-badge att-badge-late">Late {{ $record->late_minutes }}m</span>
                        @elseif ($record->is_working_day)
                            <span class="att-badge att-badge-ontime">On time</span>
                        @endif
                        @if ($record->isOnLunch())
                            <span class="att-badge att-badge-muted">On lunch</span>
                        @endif
                        @if ($record->isLateBackFromLunch())
                            <span class="att-badge att-badge-late">Back from lunch {{ $record->lunch_late_minutes }}m late</span>
                        @endif
                    </span>
                </div>

                <p class="mt-2 text-[13px] text-neutral-500 tabular-nums dark:text-neutral-400">
                    {{ $record->attendance_date->format('D, Y-m-d') }}
                    &middot;
                    @if ($record->is_working_day === false)
                        Non-working day
                    @else
                        expected {{ $record->expectedStartShopTime()?->format('H:i') }} to {{ $record->expectedEndShopTime()?->format('H:i') }}
                    @endif
                </p>

                <dl class="mt-3 grid grid-cols-3 gap-2">
                    <div class="min-w-0 rounded-lg bg-neutral-50 p-1.5 sm:p-2 dark:bg-neutral-800">
                        <dt class="att-stat-label">Clock in</dt>
                        <dd class="att-stat-value {{ ($record->late_minutes ?? 0) > 0 ? 'text-red-700 dark:text-red-300' : '' }}">{{ $record->clockInShopTime()->format('H:i') }}</dd>
                    </div>
                    <div class="min-w-0 rounded-lg bg-neutral-50 p-1.5 sm:p-2 dark:bg-neutral-800">
                        <dt class="att-stat-label">Clock out</dt>
                        <dd class="att-stat-value">{{ $record->clock_out_at ? $record->clockOutShopTime()->format('H:i') : 'Clocked in' }}</dd>
                    </div>
                    <div class="min-w-0 rounded-lg bg-neutral-50 p-1.5 sm:p-2 dark:bg-neutral-800">
                        <dt class="att-stat-label">Net worked</dt>
                        <dd class="att-stat-value">{{ \App\Models\AttendanceRecord::formatMinutes($record->duration_minutes ?? $record->workedMinutes()) }}</dd>
                    </div>
                    <div class="min-w-0 px-2">
                        <dt class="att-stat-label">Late</dt>
                        <dd class="att-stat-value {{ ($record->late_minutes ?? 0) > 0 ? 'text-red-700 dark:text-red-300' : '' }}">{{ $record->late_minutes !== null ? $record->late_minutes.'m' : '-' }}</dd>
                    </div>
                    <div class="min-w-0 px-2">
                        <dt class="att-stat-label">Early leave</dt>
                        <dd class="att-stat-value">{{ $record->early_leave_minutes !== null ? $record->early_leave_minutes.'m' : '-' }}</dd>
                    </div>
                    <div class="min-w-0 px-2">
                        <dt class="att-stat-label">Overtime</dt>
                        <dd class="att-stat-value">{{ $record->overtime_minutes !== null ? $record->overtime_minutes.'m' : '-' }}</dd>
                    </div>
                    <div class="min-w-0 px-2">
                        <dt class="att-stat-label">Lunch</dt>
                        <dd class="att-stat-value tabular-nums">
                            @if ($record->lunch_out_at)
                                {{ $record->lunchOutShopTime()->format('H:i') }}&ndash;{{ $record->lunch_in_at ? $record->lunchInShopTime()->format('H:i') : '...' }}
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div class="min-w-0 px-2">
                        <dt class="att-stat-label">Lunch length</dt>
                        <dd class="att-stat-value {{ $record->isLateBackFromLunch() || ($record->isOnLunch() && $record->lunchOverdueMinutes() > 0) ? 'text-red-700 dark:text-red-300' : '' }}">
                            {{ $record->lunch_out_at ? \App\Models\AttendanceRecord::formatMinutes($record->lunchMinutesSoFar()) : '-' }}
                        </dd>
                    </div>
                    <div class="min-w-0 px-2">
                        <dt class="att-stat-label">Gross</dt>
                        <dd class="att-stat-value">{{ \App\Models\AttendanceRecord::formatMinutes($record->grossMinutes()) }}</dd>
                    </div>
                </dl>
                @if ($record->isOnLunch())
                    <p class="mt-2 text-[13px] leading-relaxed text-neutral-500 tabular-nums dark:text-neutral-400">
                        Expected back {{ $record->expectedLunchReturnShopTime()->format('H:i') }}
                        (allowed {{ $record->lunchAllowedMinutes() }}m)
                        @if ($record->lunchOverdueMinutes() > 0)
                            <span class="att-badge att-badge-late ml-1">{{ $record->lunchOverdueMinutes() }}m over lunch</span>
                        @endif
                    </p>
                @endif

                <div class="mt-3 grid gap-1 text-[13px] leading-relaxed break-words text-neutral-500 tabular-nums dark:text-neutral-400">
                    <p><span class="font-medium text-neutral-700 dark:text-neutral-200">Location:</span> {{ $record->location?->name ?? '-' }}</p>
                    <p>
                        Distance / GPS accuracy &middot;
                        in {{ $record->clock_in_distance_meters !== null ? round($record->clock_in_distance_meters).'m' : '-' }}
                        / {{ $record->clock_in_accuracy_meters !== null ? round($record->clock_in_accuracy_meters).'m' : '-' }},
                        out {{ $record->clock_out_distance_meters !== null ? round($record->clock_out_distance_meters).'m' : '-' }}
                        / {{ $record->clock_out_accuracy_meters !== null ? round($record->clock_out_accuracy_meters).'m' : '-' }},
                        lunch out {{ $record->lunch_out_distance_meters !== null ? round($record->lunch_out_distance_meters).'m' : '-' }}
                        / {{ $record->lunch_out_accuracy_meters !== null ? round($record->lunch_out_accuracy_meters).'m' : '-' }},
                        lunch in {{ $record->lunch_in_distance_meters !== null ? round($record->lunch_in_distance_meters).'m' : '-' }}
                        / {{ $record->lunch_in_accuracy_meters !== null ? round($record->lunch_in_accuracy_meters).'m' : '-' }}
                    </p>
                </div>

                @if ($record->flagLabels() || $record->corrections->isNotEmpty())
                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                        @foreach ($record->flagLabels() as $flagLabel)
                            <span class="att-badge att-badge-flag">{{ $flagLabel }}</span>
                        @endforeach
                        @if ($record->corrections->isNotEmpty())
                            <span class="text-xs text-neutral-500 dark:text-neutral-400">Corrected {{ $record->corrections->count() }} time(s)</span>
                        @endif
                    </div>
                @endif

                @can('manage-attendance')
                    <div class="mt-3">
                        @include('admin.attendance._correction', ['record' => $record, 'variant' => 'mobile'])
                    </div>
                @endcan
            </article>
        @empty
            <div class="att-card py-8 text-center text-sm text-neutral-500 dark:text-neutral-400">
                No attendance records match these filters.
            </div>
        @endforelse
    </div>

    {{-- Desktop: full table. The wrapper owns any horizontal scrolling,
         so the page itself never overflows. --}}
    <div class="hidden overflow-x-auto rounded-xl border border-neutral-200 bg-white shadow-sm lg:block dark:border-neutral-700 dark:bg-neutral-900">
        <table class="w-full min-w-[896px] table-fixed text-left text-[13px] leading-snug">
            <thead>
                <tr class="border-b border-neutral-200 bg-neutral-50 text-[11px] tracking-wide text-neutral-500 uppercase dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400">
                    <th class="w-[82px] px-2 py-2.5 font-medium">Employee</th>
                    <th class="w-[74px] px-2 py-2.5 font-medium">Date</th>
                    <th class="w-[80px] px-2 py-2.5 font-medium">Expected</th>
                    <th class="w-[74px] px-2 py-2.5 font-medium">Clock in</th>
                    <th class="w-[84px] px-2 py-2.5 font-medium">Clock out</th>
                    <th class="w-[104px] px-2 py-2.5 font-medium">Lunch</th>
                    <th class="w-[68px] px-2 py-2.5 font-medium">Net worked</th>
                    <th class="w-[40px] px-2 py-2.5 font-medium">Late</th>
                    <th class="w-[66px] px-2 py-2.5 font-medium">Early / overtime</th>
                    <th class="w-[84px] px-2 py-2.5 font-medium">Location</th>
                    <th class="w-[82px] px-2 py-2.5 font-medium">Status / flags</th>
                    @can('manage-attendance')
                        <th class="w-[60px] px-2 py-2.5 font-medium">Correct</th>
                    @endcan
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @forelse ($records as $record)
                    <tr class="align-top">
                        <td class="px-2 py-2.5">
                            <p class="font-medium break-words text-neutral-900 dark:text-neutral-100">{{ $record->user?->name }}</p>
                            <p class="text-xs break-words text-neutral-500 dark:text-neutral-400">{{ $record->user ? \App\Models\User::roleLabel($record->user->role) : '' }}</p>
                        </td>
                        <td class="px-2 py-2.5 whitespace-nowrap text-neutral-700 tabular-nums dark:text-neutral-200">{{ $record->attendance_date->format('Y-m-d') }}</td>
                        <td class="px-2 py-2.5 whitespace-nowrap text-neutral-700 tabular-nums dark:text-neutral-200">
                            @if ($record->is_working_day === false)
                                <span class="whitespace-normal text-neutral-500 dark:text-neutral-400">Non-working day</span>
                            @else
                                {{ $record->expectedStartShopTime()?->format('H:i') }}&ndash;{{ $record->expectedEndShopTime()?->format('H:i') }}
                            @endif
                        </td>
                        <td class="px-2 py-2.5 tabular-nums {{ ($record->late_minutes ?? 0) > 0 ? 'border-l-4 border-red-600 bg-red-50 dark:bg-red-950' : 'text-neutral-700 dark:text-neutral-200' }}">
                            <span class="block {{ ($record->late_minutes ?? 0) > 0 ? 'font-bold text-red-700 dark:text-red-300' : '' }}">{{ $record->clockInShopTime()->format('H:i') }}</span>
                            @if (($record->late_minutes ?? 0) > 0)
                                <span class="att-badge att-badge-late mt-1">Late {{ $record->late_minutes }}m</span>
                            @elseif ($record->is_working_day)
                                <span class="att-badge att-badge-ontime mt-1">On time</span>
                            @endif
                        </td>
                        <td class="px-2 py-2.5 text-neutral-700 tabular-nums dark:text-neutral-200">
                            @if ($record->clock_out_at)
                                {{ $record->clockOutShopTime()->format('H:i') }}
                            @else
                                <span class="att-badge att-badge-muted">Clocked in</span>
                            @endif
                        </td>
                        <td class="px-2 py-2.5 text-neutral-700 tabular-nums dark:text-neutral-200">
                            @if ($record->lunch_out_at)
                                <span class="block whitespace-nowrap">{{ $record->lunchOutShopTime()->format('H:i') }}&ndash;{{ $record->lunch_in_at ? $record->lunchInShopTime()->format('H:i') : 'on lunch' }}</span>
                                <span class="block whitespace-nowrap text-neutral-500 dark:text-neutral-400">{{ \App\Models\AttendanceRecord::formatMinutes($record->lunchMinutesSoFar()) }} of {{ $record->lunchAllowedMinutes() }}m</span>
                                @if ($record->isLateBackFromLunch())
                                    <span class="att-badge att-badge-late mt-1">Back {{ $record->lunch_late_minutes }}m late</span>
                                @elseif ($record->isOnLunch() && $record->lunchOverdueMinutes() > 0)
                                    <span class="att-badge att-badge-late mt-1">{{ $record->lunchOverdueMinutes() }}m over</span>
                                @elseif ($record->isOnLunch())
                                    <span class="att-badge att-badge-muted mt-1">On lunch</span>
                                @endif
                            @else
                                <span class="text-neutral-500 dark:text-neutral-400">-</span>
                            @endif
                        </td>
                        <td class="px-2 py-2.5 whitespace-nowrap text-neutral-700 tabular-nums dark:text-neutral-200">
                            {{ \App\Models\AttendanceRecord::formatMinutes($record->duration_minutes ?? $record->workedMinutes()) }}
                            <span class="block text-[11px] text-neutral-500 dark:text-neutral-400">gross {{ \App\Models\AttendanceRecord::formatMinutes($record->grossMinutes()) }}</span>
                        </td>
                        <td class="px-2 py-2.5 tabular-nums {{ ($record->late_minutes ?? 0) > 0 ? 'bg-red-50 font-bold text-red-700 dark:bg-red-950 dark:text-red-300' : 'text-neutral-700 dark:text-neutral-200' }}">
                            {{ $record->late_minutes !== null ? $record->late_minutes.'m' : '-' }}
                        </td>
                        <td class="px-2 py-2.5 text-neutral-700 tabular-nums dark:text-neutral-200">
                            <span class="block whitespace-nowrap"><span class="text-neutral-500 dark:text-neutral-400">Early</span> {{ $record->early_leave_minutes !== null ? $record->early_leave_minutes.'m' : '-' }}</span>
                            <span class="block whitespace-nowrap"><span class="text-neutral-500 dark:text-neutral-400">OT</span> {{ $record->overtime_minutes !== null ? $record->overtime_minutes.'m' : '-' }}</span>
                        </td>
                        <td class="px-2 py-2.5 text-neutral-700 dark:text-neutral-200">
                            <span class="block break-words">{{ $record->location?->name ?? '-' }}</span>
                            <span class="mt-0.5 block text-[11px] leading-relaxed whitespace-nowrap text-neutral-500 tabular-nums dark:text-neutral-400">
                                In {{ $record->clock_in_distance_meters !== null ? round($record->clock_in_distance_meters).'m' : '-' }}
                                / {{ $record->clock_in_accuracy_meters !== null ? round($record->clock_in_accuracy_meters).'m' : '-' }}<br>
                                Out {{ $record->clock_out_distance_meters !== null ? round($record->clock_out_distance_meters).'m' : '-' }}
                                / {{ $record->clock_out_accuracy_meters !== null ? round($record->clock_out_accuracy_meters).'m' : '-' }}<br>
                                Lunch out {{ $record->lunch_out_distance_meters !== null ? round($record->lunch_out_distance_meters).'m' : '-' }}
                                / {{ $record->lunch_out_accuracy_meters !== null ? round($record->lunch_out_accuracy_meters).'m' : '-' }}<br>
                                Lunch in {{ $record->lunch_in_distance_meters !== null ? round($record->lunch_in_distance_meters).'m' : '-' }}
                                / {{ $record->lunch_in_accuracy_meters !== null ? round($record->lunch_in_accuracy_meters).'m' : '-' }}
                            </span>
                        </td>
                        <td class="px-2 py-2.5">
                            @forelse ($record->flagLabels() as $flagLabel)
                                <span class="att-badge att-badge-flag mb-1 rounded-lg px-2 py-1 text-left leading-tight whitespace-normal">{{ $flagLabel }}</span>
                            @empty
                                <span class="text-neutral-500 dark:text-neutral-400">-</span>
                            @endforelse
                            @if ($record->corrections->isNotEmpty())
                                <span class="block text-xs text-neutral-500 dark:text-neutral-400">Corrected {{ $record->corrections->count() }} time(s)</span>
                            @endif
                        </td>
                        @can('manage-attendance')
                            <td class="px-2 py-1.5">
                                @include('admin.attendance._correction', ['record' => $record, 'variant' => 'desktop'])
                            </td>
                        @endcan
                    </tr>
                @empty
                    <tr>
                        <td colspan="12" class="px-4 py-8 text-center text-neutral-500 dark:text-neutral-400">No attendance records match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="att-pagination">
        {{ $records->links() }}
    </div>
</div>

<script>
    // Filters start collapsed on phones and open on desktop.
    if (window.matchMedia('(min-width: 1024px)').matches) {
        document.querySelectorAll('[data-att-filters]').forEach(function (panel) { panel.open = true; });
    }
</script>
@endcomponent
