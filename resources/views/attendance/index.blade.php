@component('components.layouts.app')
@section('title', __('Attendance'))

<div class="att-page max-w-3xl">
    <h1 class="att-title">Attendance</h1>
    <p class="att-subtitle mb-5">Clock in and out from your own account, with one lunch break. Clock in and back from lunch only work inside an approved location area.</p>

    @if (session('success'))
        <div class="att-alert att-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="att-alert att-alert-error">{{ $errors->first() }}</div>
    @endif

    <div class="att-card mb-4">
        <div class="mb-4 flex flex-wrap items-center gap-2">
            @if ($isWorkingDay)
                <span class="att-chip">
                    <span class="size-2 shrink-0 rounded-full bg-emerald-600" aria-hidden="true"></span>
                    Working day today &middot; {{ $setting->start_time }} to {{ $setting->end_time }}
                    @if ($setting->late_grace_minutes > 0)
                        &middot; late grace {{ $setting->late_grace_minutes }} minutes
                    @endif
                    &middot; lunch {{ $setting->lunch_allowed_minutes ?? 60 }} minutes
                </span>
            @else
                <span class="att-chip">
                    <span class="size-2 shrink-0 rounded-full bg-neutral-400" aria-hidden="true"></span>
                    Non-working day today &middot; schedule is {{ $setting->scheduleLabel() }}
                </span>
                <p class="w-full text-[13px] leading-relaxed text-neutral-500 dark:text-neutral-400">
                    Clock in is allowed, but flagged for admin review.
                </p>
            @endif
        </div>

        @if ($openRecord && $openRecord->isOnLunch())
            <p class="att-stat-label">You are on lunch</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 tabular-nums dark:text-neutral-100">
                Since {{ $openRecord->lunchOutShopTime()->format('H:i') }}
            </p>
            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1.5 text-sm text-neutral-500 dark:text-neutral-400">
                <span>Be back by <span class="font-semibold text-neutral-900 tabular-nums dark:text-neutral-100">{{ $openRecord->expectedLunchReturnShopTime()->format('H:i') }}</span>
                    ({{ $openRecord->lunchAllowedMinutes() }} minutes allowed)</span>
                <span data-lunch-timer data-lunch-out-ms="{{ $openRecord->lunch_out_at->getTimestampMs() }}"
                    data-lunch-allowed="{{ $openRecord->lunchAllowedMinutes() }}"
                    class="font-medium text-neutral-900 tabular-nums dark:text-neutral-100">{{ \App\Models\AttendanceRecord::formatMinutes($openRecord->lunchMinutesSoFar()) }} so far</span>
                @if ($openRecord->lunchOverdueMinutes() > 0)
                    <span class="att-badge att-badge-late" data-lunch-overdue>{{ $openRecord->lunchOverdueMinutes() }}m over, admin can see this</span>
                @endif
                <span>worked {{ \App\Models\AttendanceRecord::formatMinutes($openRecord->workedMinutes()) }} so far, paused on lunch</span>
            </div>
        @elseif ($openRecord)
            <p class="att-stat-label">You are clocked in</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 tabular-nums dark:text-neutral-100">
                Since {{ $openRecord->clockInShopTime()->format('H:i') }}
            </p>
            <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1.5 text-sm text-neutral-500 dark:text-neutral-400">
                <span>{{ $openRecord->location?->name ?? 'Approved location' }}</span>
                @if ($openRecord->late_minutes > 0)
                    <span class="att-badge att-badge-late">Late {{ $openRecord->late_minutes }}m</span>
                @elseif ($openRecord->is_working_day)
                    <span class="att-badge att-badge-ontime">On time</span>
                @endif
                <span>worked <span class="font-medium text-neutral-900 tabular-nums dark:text-neutral-100" data-worked-duration data-clock-in-ms="{{ $openRecord->clock_in_at->getTimestampMs() + ($openRecord->lunch_duration_minutes ?? 0) * 60000 }}">{{ \App\Models\AttendanceRecord::formatMinutes($openRecord->workedMinutes()) }}</span> so far</span>
                @if ($openRecord->hasCompletedLunch())
                    <span>lunch {{ $openRecord->lunchOutShopTime()->format('H:i') }} to {{ $openRecord->lunchInShopTime()->format('H:i') }}
                        ({{ \App\Models\AttendanceRecord::formatMinutes($openRecord->lunch_duration_minutes) }})</span>
                    @if ($openRecord->isLateBackFromLunch())
                        <span class="att-badge att-badge-late">Back from lunch {{ $openRecord->lunch_late_minutes }}m late</span>
                    @endif
                @endif
            </div>
        @elseif ($todayRecords->isNotEmpty())
            <p class="att-stat-label">Today</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 dark:text-neutral-100">Clocked out</p>
            <p class="mt-2 text-sm leading-relaxed text-neutral-500 tabular-nums dark:text-neutral-400">
                Last clock out {{ $todayRecords->first()->clockOutShopTime()?->format('H:i') }} &middot;
                worked {{ \App\Models\AttendanceRecord::formatMinutes($todayRecords->sum('duration_minutes')) }} today
            </p>
        @else
            <p class="att-stat-label">Today</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 dark:text-neutral-100">Not clocked in yet</p>
        @endif

        @if ($locations->isEmpty())
            <div class="att-alert att-alert-neutral mt-4 mb-0">
                No attendance location is set up yet. Please contact admin before clocking in.
            </div>
        @else
            <div class="mt-4 rounded-lg border border-neutral-200 px-3 py-3 text-sm dark:border-neutral-700" data-location-state>
                <p class="flex items-start gap-2 font-medium break-words text-neutral-900 dark:text-neutral-100">
                    <span class="mt-1.5 size-2 shrink-0 rounded-full bg-neutral-400" data-location-dot aria-hidden="true"></span>
                    <span data-location-title>Checking your location...</span>
                </p>
                <p class="mt-1 pl-4 leading-relaxed break-words text-neutral-500 dark:text-neutral-400" data-location-detail>Allow location access when your browser asks. Your position is only sent when you clock in or out, or start and end lunch.</p>
                <button type="button" data-location-retry
                    class="mt-3 ml-4 hidden min-h-11 w-[calc(100%-1rem)] rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 sm:w-auto dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                    Try location again
                </button>
            </div>

            @if (! $openRecord)
                <form method="POST" action="{{ route('attendance.clock-in') }}" class="mt-4" data-attendance-form>
                    @csrf
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <input type="hidden" name="accuracy_meters" data-accuracy>
                    <button type="submit" data-clock-in-button disabled
                        class="att-btn att-btn-primary min-h-14 w-full text-base">
                        Clock in
                    </button>
                    <p class="mt-2 text-center text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">The button turns on once your location is found. The server checks the area again when you tap it.</p>
                </form>
            @elseif ($openRecord->isOnLunch())
                <form method="POST" action="{{ route('attendance.lunch-in') }}" class="mt-4" data-attendance-form>
                    @csrf
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <input type="hidden" name="accuracy_meters" data-accuracy>
                    <button type="submit" data-clock-in-button disabled
                        class="att-btn att-btn-primary min-h-14 w-full text-base">
                        Back from lunch
                    </button>
                    <p class="mt-2 text-center text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">Clock back in inside the approved area, by {{ $openRecord->expectedLunchReturnShopTime()->format('H:i') }}. Later than that is shown to admin with the exact minutes late.</p>
                </form>
            @else
                @if ($openRecord->lunch_out_at === null)
                    <form method="POST" action="{{ route('attendance.lunch-out') }}" class="mt-4" data-attendance-form>
                        @csrf
                        <input type="hidden" name="latitude" data-latitude>
                        <input type="hidden" name="longitude" data-longitude>
                        <input type="hidden" name="accuracy_meters" data-accuracy>
                        <button type="submit"
                            class="att-btn att-btn-primary min-h-14 w-full text-base">
                            Start lunch
                        </button>
                        <p class="mt-2 text-center text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">One lunch break, {{ $openRecord->lunchAllowedMinutes() }} minutes allowed. Starting lunch outside the approved area is flagged for admin review.</p>
                    </form>
                @endif
                <form method="POST" action="{{ route('attendance.clock-out') }}" class="mt-3" data-attendance-form>
                    @csrf
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <input type="hidden" name="accuracy_meters" data-accuracy>
                    <button type="submit"
                        class="att-btn {{ $openRecord->lunch_out_at === null ? 'att-btn-secondary' : 'att-btn-primary' }} min-h-14 w-full text-base">
                        Clock out
                    </button>
                    <p class="mt-2 text-center text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">Clocking out outside the approved area is allowed, but it is flagged for admin review.</p>
                </form>
            @endif
        @endif
    </div>

    <div class="att-card">
        <h2 class="mb-3 text-base font-semibold text-neutral-900 dark:text-neutral-100">Your recent attendance</h2>
        @if ($recentRecords->isEmpty())
            <p class="text-sm text-neutral-500 dark:text-neutral-400">No attendance records yet.</p>
        @else
            <div class="grid gap-3">
                @foreach ($recentRecords as $record)
                    <div class="min-w-0 rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                        <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-neutral-900 tabular-nums dark:text-neutral-100">
                                    {{ $record->attendance_date->format('D, M j') }}
                                    &middot; {{ $record->clockInShopTime()->format('H:i') }}
                                    @if ($record->clock_out_at)
                                        to {{ $record->clockOutShopTime()->format('H:i') }}
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs leading-relaxed break-words text-neutral-500 tabular-nums dark:text-neutral-400">
                                    {{ $record->location?->name ?? 'Approved location' }}
                                    @if ($record->is_working_day === false)
                                        &middot; non-working day
                                    @elseif ($record->expected_start_at)
                                        &middot; expected {{ $record->expectedStartShopTime()->format('H:i') }} to {{ $record->expectedEndShopTime()->format('H:i') }}
                                    @endif
                                </p>
                            </div>
                            <span class="att-badge att-badge-muted shrink-0">
                                {{ $record->isOnLunch() ? 'On lunch' : ($record->isOpen() ? 'Clocked in' : \App\Models\AttendanceRecord::formatMinutes($record->duration_minutes)) }}
                            </span>
                        </div>
                        @if ($record->lunch_out_at)
                            <p class="mt-2 text-xs leading-relaxed text-neutral-500 tabular-nums dark:text-neutral-400">
                                Lunch {{ $record->lunchOutShopTime()->format('H:i') }}
                                @if ($record->lunch_in_at)
                                    to {{ $record->lunchInShopTime()->format('H:i') }}
                                    ({{ \App\Models\AttendanceRecord::formatMinutes($record->lunch_duration_minutes) }},
                                    allowed {{ $record->lunchAllowedMinutes() }}m)
                                    &middot; gross {{ \App\Models\AttendanceRecord::formatMinutes($record->grossMinutes()) }},
                                    net worked {{ \App\Models\AttendanceRecord::formatMinutes($record->workedMinutes()) }}
                                @else
                                    &middot; expected back {{ $record->expectedLunchReturnShopTime()->format('H:i') }}
                                @endif
                            </p>
                        @endif
                        @if ($record->late_minutes > 0 || $record->early_leave_minutes > 0 || $record->overtime_minutes > 0 || $record->isLateBackFromLunch() || ($record->is_working_day && $record->late_minutes !== null))
                            <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                @if ($record->late_minutes > 0)
                                    <span class="att-badge att-badge-late">Late {{ $record->late_minutes }}m</span>
                                @elseif ($record->is_working_day && $record->late_minutes !== null)
                                    <span class="att-badge att-badge-ontime">On time</span>
                                @endif
                                @if ($record->early_leave_minutes > 0)
                                    <span class="att-badge att-badge-muted">Left {{ $record->early_leave_minutes }}m early</span>
                                @endif
                                @if ($record->isLateBackFromLunch())
                                    <span class="att-badge att-badge-late">Back from lunch {{ $record->lunch_late_minutes }}m late</span>
                                @endif
                                @if ($record->overtime_minutes > 0)
                                    <span class="att-badge att-badge-muted">Overtime {{ $record->overtime_minutes }}m</span>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

@php
    $locationPreview = $locations->map(fn ($location) => [
        'name' => $location->name,
        'latitude' => (float) $location->latitude,
        'longitude' => (float) $location->longitude,
        'radius_meters' => (int) $location->radius_meters,
    ])->values();
@endphp
<script>
    (function () {
        var locations = @json($locationPreview);

        var stateBox = document.querySelector('[data-location-state]');
        var dot = document.querySelector('[data-location-dot]');
        var title = document.querySelector('[data-location-title]');
        var detail = document.querySelector('[data-location-detail]');
        var retry = document.querySelector('[data-location-retry]');
        var clockInButton = document.querySelector('[data-clock-in-button]');

        function distanceMeters(lat1, lng1, lat2, lng2) {
            var earth = 6371000;
            var dLat = (lat2 - lat1) * Math.PI / 180;
            var dLng = (lng2 - lng1) * Math.PI / 180;
            var a = Math.sin(dLat / 2) * Math.sin(dLat / 2)
                + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180)
                * Math.sin(dLng / 2) * Math.sin(dLng / 2);
            return earth * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        // tone: 'neutral' while checking, 'inside' green, 'outside' red.
        function showState(heading, text, canRetry, tone) {
            if (!title) return;
            title.textContent = heading;
            detail.textContent = text;
            retry.classList.toggle('hidden', !canRetry);
            if (stateBox) {
                stateBox.classList.toggle('border-emerald-300', tone === 'inside');
                stateBox.classList.toggle('bg-emerald-50', tone === 'inside');
                stateBox.classList.toggle('dark:border-emerald-900', tone === 'inside');
                stateBox.classList.toggle('dark:bg-emerald-950', tone === 'inside');
                stateBox.classList.toggle('border-red-300', tone === 'outside');
                stateBox.classList.toggle('bg-red-50', tone === 'outside');
                stateBox.classList.toggle('dark:border-red-900', tone === 'outside');
                stateBox.classList.toggle('dark:bg-red-950', tone === 'outside');
            }
            if (dot) {
                dot.classList.toggle('bg-emerald-600', tone === 'inside');
                dot.classList.toggle('bg-red-600', tone === 'outside');
                dot.classList.toggle('bg-neutral-400', tone !== 'inside' && tone !== 'outside');
            }
        }

        function locate() {
            if (!locations.length || !title) return;

            if (!navigator.geolocation) {
                showState('Location is not available on this device',
                    'This browser cannot share GPS location. Try a phone browser with location turned on, or contact admin.', false, 'outside');
                return;
            }

            showState('Checking your location...', 'Allow location access when your browser asks.', false, 'neutral');

            navigator.geolocation.getCurrentPosition(function (position) {
                var lat = position.coords.latitude;
                var lng = position.coords.longitude;
                var accuracy = position.coords.accuracy || null;

                document.querySelectorAll('[data-latitude]').forEach(function (input) { input.value = lat; });
                document.querySelectorAll('[data-longitude]').forEach(function (input) { input.value = lng; });
                document.querySelectorAll('[data-accuracy]').forEach(function (input) { input.value = accuracy === null ? '' : accuracy; });

                var nearest = null;
                locations.forEach(function (location) {
                    var distance = distanceMeters(lat, lng, location.latitude, location.longitude);
                    var effective = Math.max(0, distance - Math.min(accuracy || 0, 30));
                    var candidate = { location: location, distance: distance, inside: effective <= location.radius_meters };
                    if (!nearest || (candidate.inside && !nearest.inside)
                        || (candidate.inside === nearest.inside && candidate.distance < nearest.distance)) {
                        nearest = candidate;
                    }
                });

                if (clockInButton) clockInButton.disabled = false;

                if (nearest.inside) {
                    showState('You are inside the approved area',
                        'About ' + Math.round(nearest.distance) + 'm from ' + nearest.location.name
                        + ' (allowed within ' + nearest.location.radius_meters + 'm).', true, 'inside');
                } else {
                    showState('You are outside the approved area',
                        'About ' + Math.round(nearest.distance) + 'm from ' + nearest.location.name
                        + '. Clock in is only allowed within ' + nearest.location.radius_meters
                        + 'm. Move closer, then try location again.', true, 'outside');
                }
            }, function (error) {
                if (error.code === error.PERMISSION_DENIED) {
                    showState('Location permission is off',
                        'Turn on location for this site in your browser settings, make sure phone GPS is on, then try again.', true, 'outside');
                } else if (error.code === error.TIMEOUT) {
                    showState('Location timed out',
                        'GPS took too long to answer. Move near a window or outside for a moment, then try again.', true, 'outside');
                } else {
                    showState('Location is unavailable',
                        'Your device could not find its position. Check that GPS is on, then try again.', true, 'outside');
                }
            }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
        }

        if (retry) retry.addEventListener('click', locate);
        locate();

        var worked = document.querySelector('[data-worked-duration]');
        if (worked) {
            var started = parseInt(worked.getAttribute('data-clock-in-ms'), 10);
            var tick = function () {
                var minutes = Math.max(0, Math.floor((Date.now() - started) / 60000));
                worked.textContent = Math.floor(minutes / 60) + 'h '
                    + String(minutes % 60).padStart(2, '0') + 'm';
            };
            tick();
            setInterval(tick, 30000);
        }

        var lunchTimer = document.querySelector('[data-lunch-timer]');
        if (lunchTimer) {
            var lunchStarted = parseInt(lunchTimer.getAttribute('data-lunch-out-ms'), 10);
            var lunchAllowed = parseInt(lunchTimer.getAttribute('data-lunch-allowed'), 10);
            var lunchTick = function () {
                var minutes = Math.max(0, Math.floor((Date.now() - lunchStarted) / 60000));
                var text = Math.floor(minutes / 60) + 'h '
                    + String(minutes % 60).padStart(2, '0') + 'm so far';
                if (minutes > lunchAllowed) {
                    text += ', ' + (minutes - lunchAllowed) + 'm over';
                } else if (minutes < lunchAllowed) {
                    text += ', ' + (lunchAllowed - minutes) + 'm left';
                }
                lunchTimer.textContent = text;
            };
            lunchTick();
            setInterval(lunchTick, 30000);
        }
    })();
</script>
@endcomponent
