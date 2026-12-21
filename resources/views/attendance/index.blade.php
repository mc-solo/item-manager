@component('components.layouts.app')
@section('title', __('Attendance'))

<div class="mx-auto max-w-3xl p-4 sm:p-6">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Attendance</h1>
    <p class="mb-6 text-sm text-neutral-500">Clock in and out from your own account. Clock in only works inside an approved location area.</p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-900 bg-neutral-900 px-3 py-2 text-sm text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <p class="mb-4 text-sm text-neutral-500">
            @if ($isWorkingDay)
                Working day today &middot; {{ $setting->start_time }} to {{ $setting->end_time }}
                @if ($setting->late_grace_minutes > 0)
                    &middot; late grace {{ $setting->late_grace_minutes }} minutes
                @endif
            @else
                Non-working day today &middot; schedule is {{ $setting->scheduleLabel() }}.
                Clock in is allowed, but flagged for admin review.
            @endif
        </p>

        @if ($openRecord)
            <p class="text-sm text-neutral-500">You are clocked in</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 dark:text-neutral-100">
                Since {{ $openRecord->clockInShopTime()->format('H:i') }}
            </p>
            <p class="mt-1 text-sm text-neutral-500">
                {{ $openRecord->location?->name ?? 'Approved location' }} &middot;
                @if ($openRecord->late_minutes > 0)
                    <span class="rounded-full bg-red-600 px-2 py-1 text-xs font-bold text-white">Late {{ $openRecord->late_minutes }}m</span> &middot;
                @endif
                worked <span data-worked-duration data-clock-in-ms="{{ $openRecord->clock_in_at->getTimestampMs() }}">{{ \App\Models\AttendanceRecord::formatMinutes($openRecord->workedMinutes()) }}</span> so far
            </p>
        @elseif ($todayRecords->isNotEmpty())
            <p class="text-sm text-neutral-500">Today</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 dark:text-neutral-100">Clocked out</p>
            <p class="mt-1 text-sm text-neutral-500">
                Last clock out {{ $todayRecords->first()->clockOutShopTime()?->format('H:i') }} &middot;
                worked {{ \App\Models\AttendanceRecord::formatMinutes($todayRecords->sum('duration_minutes')) }} today
            </p>
        @else
            <p class="text-sm text-neutral-500">Today</p>
            <p class="mt-1 text-3xl font-bold text-neutral-900 dark:text-neutral-100">Not clocked in yet</p>
        @endif

        @if ($locations->isEmpty())
            <div class="mt-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-3 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
                No attendance location is set up yet. Please contact admin before clocking in.
            </div>
        @else
            <div class="mt-4 rounded-lg border border-neutral-200 px-3 py-3 text-sm dark:border-neutral-700" data-location-state>
                <p class="font-medium text-neutral-900 dark:text-neutral-100" data-location-title>Checking your location...</p>
                <p class="mt-1 text-neutral-500" data-location-detail>Allow location access when your browser asks. Your position is only sent when you clock in or out.</p>
                <button type="button" data-location-retry
                    class="mt-3 hidden rounded-lg border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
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
                        class="w-full rounded-lg bg-neutral-900 px-4 py-3 text-base font-semibold text-white hover:bg-neutral-700 disabled:cursor-not-allowed disabled:opacity-40 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                        Clock in
                    </button>
                    <p class="mt-2 text-center text-xs text-neutral-500">The button turns on once your location is found. The server checks the area again when you tap it.</p>
                </form>
            @else
                <form method="POST" action="{{ route('attendance.clock-out') }}" class="mt-4" data-attendance-form>
                    @csrf
                    <input type="hidden" name="latitude" data-latitude>
                    <input type="hidden" name="longitude" data-longitude>
                    <input type="hidden" name="accuracy_meters" data-accuracy>
                    <button type="submit"
                        class="w-full rounded-lg bg-neutral-900 px-4 py-3 text-base font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                        Clock out
                    </button>
                    <p class="mt-2 text-center text-xs text-neutral-500">Clocking out outside the approved area is allowed, but it is flagged for admin review.</p>
                </form>
            @endif
        @endif
    </div>

    <div class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <h2 class="mb-3 text-base font-semibold text-neutral-900 dark:text-neutral-100">Your recent attendance</h2>
        @if ($recentRecords->isEmpty())
            <p class="text-sm text-neutral-500">No attendance records yet.</p>
        @else
            <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @foreach ($recentRecords as $record)
                    <div class="flex flex-wrap items-baseline justify-between gap-2 py-3">
                        <div>
                            <p class="text-sm font-medium text-neutral-900 dark:text-neutral-100">
                                {{ $record->attendance_date->format('D, M j') }}
                                &middot; {{ $record->clockInShopTime()->format('H:i') }}
                                @if ($record->clock_out_at)
                                    to {{ $record->clockOutShopTime()->format('H:i') }}
                                @endif
                            </p>
                            <p class="text-xs text-neutral-500">
                                {{ $record->location?->name ?? 'Approved location' }}
                                @if ($record->is_working_day === false)
                                    &middot; non-working day
                                @elseif ($record->expected_start_at)
                                    &middot; expected {{ $record->expectedStartShopTime()->format('H:i') }} to {{ $record->expectedEndShopTime()->format('H:i') }}
                                @endif
                                @if ($record->late_minutes > 0)
                                    &middot; <span class="rounded-full bg-red-600 px-2 py-0.5 font-bold whitespace-nowrap text-white">Late {{ $record->late_minutes }}m</span>
                                @endif
                                @if ($record->early_leave_minutes > 0)
                                    &middot; left {{ $record->early_leave_minutes }}m early
                                @endif
                                @if ($record->overtime_minutes > 0)
                                    &middot; overtime {{ $record->overtime_minutes }}m
                                @endif
                            </p>
                        </div>
                        <span class="rounded-full border border-neutral-300 px-2 py-1 text-xs font-medium text-neutral-700 dark:border-neutral-700 dark:text-neutral-200">
                            {{ $record->isOpen() ? 'Clocked in' : \App\Models\AttendanceRecord::formatMinutes($record->duration_minutes) }}
                        </span>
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

        function showState(heading, text, canRetry) {
            if (!title) return;
            title.textContent = heading;
            detail.textContent = text;
            retry.classList.toggle('hidden', !canRetry);
        }

        function locate() {
            if (!locations.length || !title) return;

            if (!navigator.geolocation) {
                showState('Location is not available on this device',
                    'This browser cannot share GPS location. Try a phone browser with location turned on, or contact admin.', false);
                return;
            }

            showState('Checking your location...', 'Allow location access when your browser asks.', false);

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
                        + ' (allowed within ' + nearest.location.radius_meters + 'm).', true);
                } else {
                    showState('You are outside the approved area',
                        'About ' + Math.round(nearest.distance) + 'm from ' + nearest.location.name
                        + '. Clock in is only allowed within ' + nearest.location.radius_meters
                        + 'm. Move closer, then try location again.', true);
                }
            }, function (error) {
                if (error.code === error.PERMISSION_DENIED) {
                    showState('Location permission is off',
                        'Turn on location for this site in your browser settings, make sure phone GPS is on, then try again.', true);
                } else if (error.code === error.TIMEOUT) {
                    showState('Location timed out',
                        'GPS took too long to answer. Move near a window or outside for a moment, then try again.', true);
                } else {
                    showState('Location is unavailable',
                        'Your device could not find its position. Check that GPS is on, then try again.', true);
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
    })();
</script>
@endcomponent
