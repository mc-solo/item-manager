@component('components.layouts.app')
@section('title', __('Attendance locations'))

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="att-page max-w-4xl">
    <h1 class="att-title">Attendance locations</h1>
    <p class="att-subtitle mb-5">Employees can only clock in within the radius of an active location. Set the pin while standing at the workplace, tap the map, or type coordinates manually.</p>

    @if (session('success'))
        <div class="att-alert att-alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="att-alert att-alert-error">{{ $errors->first() }}</div>
    @endif

    @if ($locations->where('is_active', true)->isEmpty())
        <div class="att-alert att-alert-neutral">
            No active attendance location yet. Add one below so employees can clock in.
        </div>
    @endif

    <div class="att-card mb-4">
        <h2 class="mb-3 text-base font-semibold text-neutral-900 dark:text-neutral-100">Add a location</h2>

        <div id="attendance-map" class="mb-2 h-[260px] w-full max-w-full overflow-hidden rounded-lg border border-neutral-200 sm:h-[320px] dark:border-neutral-700" style="z-index: 0;"></div>
        <p class="mb-4 text-xs leading-relaxed text-neutral-500 dark:text-neutral-400" data-map-note>Tap the map to drop the pin for the new location. If the map does not load, manual coordinates and current location still work.</p>

        @include('admin.attendance._location-form', [
            'action' => route('admin.attendance.locations.store'),
            'method' => 'POST',
            'location' => null,
            'submitLabel' => 'Add location',
            'withIds' => true,
        ])
    </div>

    <div class="att-card">
        <h2 class="mb-3 text-base font-semibold text-neutral-900 dark:text-neutral-100">Locations</h2>
        @if ($locations->isEmpty())
            <p class="text-sm text-neutral-500 dark:text-neutral-400">No locations added yet.</p>
        @else
            <div class="grid gap-3">
                @foreach ($locations as $location)
                    <div class="min-w-0 rounded-lg border border-neutral-200 p-3.5 dark:border-neutral-700">
                        <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-2">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold break-words text-neutral-900 dark:text-neutral-100">{{ $location->name }}</p>
                                <p class="mt-0.5 text-xs leading-relaxed break-all text-neutral-500 tabular-nums dark:text-neutral-400">
                                    {{ number_format($location->latitude, 7) }}, {{ number_format($location->longitude, 7) }}
                                </p>
                            </div>
                            @if ($location->is_active)
                                <span class="att-badge att-badge-ontime shrink-0">Active</span>
                            @else
                                <span class="att-badge att-badge-muted shrink-0">Inactive</span>
                            @endif
                        </div>

                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <span class="att-badge att-badge-muted">Radius {{ $location->radius_meters }}m</span>
                            <span class="att-badge att-badge-muted">{{ $location->records_count }} records</span>
                        </div>

                        {{-- Edit and Activate/Deactivate: stacked full-width
                             buttons on phones, one balanced row on desktop.
                             The edit form opens under its summary. --}}
                        <div class="mt-3 grid gap-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-start">
                            <details class="min-w-0">
                                <summary class="att-summary w-full justify-center rounded-lg border border-neutral-300 px-3 dark:border-neutral-700">
                                    Edit location
                                    <span class="att-chevron" aria-hidden="true">&#9662;</span>
                                </summary>
                                <div class="min-w-0 pt-3">
                                    @include('admin.attendance._location-form', [
                                        'action' => route('admin.attendance.locations.update', $location),
                                        'method' => 'PUT',
                                        'location' => $location,
                                        'submitLabel' => 'Save changes',
                                        'withIds' => false,
                                    ])
                                </div>
                            </details>
                            <form method="POST" action="{{ route('admin.attendance.locations.toggle', $location) }}" class="min-w-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="att-btn att-btn-secondary w-full px-4 sm:w-auto">
                                    {{ $location->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    (function () {
        var createForm = document.querySelector('[data-location-form]');
        var latInput = createForm ? createForm.querySelector('[data-latitude-input]') : null;
        var lngInput = createForm ? createForm.querySelector('[data-longitude-input]') : null;
        var mapNote = document.querySelector('[data-map-note]');

        function setCreatePin(lat, lng) {
            if (latInput) latInput.value = Number(lat).toFixed(7);
            if (lngInput) lngInput.value = Number(lng).toFixed(7);
        }

        // Map is a helper only. If the CDN or tiles fail, manual
        // coordinates and current location below still work.
        try {
            if (typeof L === 'undefined') throw new Error('map unavailable');

            // Generic sample centre until a pin is dropped; never a
            // real workplace position.
            var startLat = parseFloat(latInput && latInput.value) || 9.0;
            var startLng = parseFloat(lngInput && lngInput.value) || 38.75;
            var map = L.map('attendance-map').setView([startLat, startLng], 15);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            var marker = null;
            var circle = null;
            function drawPin(lat, lng) {
                if (marker) marker.setLatLng([lat, lng]);
                else marker = L.marker([lat, lng], {
                    icon: L.divIcon({
                        className: '',
                        html: '<span style="display:block;width:16px;height:16px;border-radius:9999px;background:#171717;border:3px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4)"></span>',
                        iconSize: [16, 16],
                        iconAnchor: [8, 8]
                    })
                }).addTo(map);
                var radius = parseInt(document.getElementById('radius_meters').value, 10) || 50;
                if (circle) circle.setLatLng([lat, lng]).setRadius(radius);
                else circle = L.circle([lat, lng], { radius: radius, color: '#171717', weight: 1 }).addTo(map);
            }

            if (latInput && latInput.value && lngInput && lngInput.value) {
                drawPin(parseFloat(latInput.value), parseFloat(lngInput.value));
            }

            map.on('click', function (event) {
                setCreatePin(event.latlng.lat, event.latlng.lng);
                drawPin(event.latlng.lat, event.latlng.lng);
            });

            document.getElementById('radius_meters').addEventListener('input', function () {
                if (marker) drawPin(marker.getLatLng().lat, marker.getLatLng().lng);
            });
        } catch (error) {
            var mapBox = document.getElementById('attendance-map');
            if (mapBox) mapBox.style.display = 'none';
            if (mapNote) mapNote.textContent = 'Map could not load. Type coordinates manually or use your current location.';
        }

        document.querySelectorAll('[data-use-current-location]').forEach(function (button) {
            button.addEventListener('click', function () {
                var form = button.closest('[data-location-form]');
                var message = form.querySelector('[data-location-message]');
                function show(text) {
                    message.textContent = text;
                    message.classList.remove('hidden');
                }

                if (!navigator.geolocation) {
                    show('This browser cannot share GPS location. Type coordinates manually.');
                    return;
                }

                show('Checking your location...');
                navigator.geolocation.getCurrentPosition(function (position) {
                    form.querySelector('[data-latitude-input]').value = position.coords.latitude.toFixed(7);
                    form.querySelector('[data-longitude-input]').value = position.coords.longitude.toFixed(7);
                    show('Coordinates filled from your current location. Accuracy about '
                        + Math.round(position.coords.accuracy || 0) + 'm. Check the radius, then save.');
                }, function (error) {
                    if (error.code === error.PERMISSION_DENIED) {
                        show('Location permission is off. Turn on location for this site, or type coordinates manually.');
                    } else {
                        show('Location could not be found. Check GPS is on, or type coordinates manually.');
                    }
                }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 30000 });
            });
        });
    })();
</script>
@endcomponent
