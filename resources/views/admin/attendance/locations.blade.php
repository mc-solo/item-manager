@component('components.layouts.app')
@section('title', __('Attendance locations'))

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="mx-auto max-w-4xl p-4 sm:p-6">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Attendance locations</h1>
    <p class="mb-6 text-sm text-neutral-500">Employees can only clock in within the radius of an active location. Set the pin while standing at the workplace, tap the map, or type coordinates manually.</p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-900 bg-neutral-900 px-3 py-2 text-sm text-white dark:border-neutral-100 dark:bg-neutral-100 dark:text-neutral-900">{{ $errors->first() }}</div>
    @endif

    @if ($locations->where('is_active', true)->isEmpty())
        <div class="mb-6 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-3 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">
            No active attendance location yet. Add one below so employees can clock in.
        </div>
    @endif

    <div class="mb-6 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <h2 class="mb-3 text-base font-semibold text-neutral-900 dark:text-neutral-100">Add a location</h2>

        <div id="attendance-map" class="mb-2 w-full overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700" style="height: 320px; z-index: 0;"></div>
        <p class="mb-4 text-xs text-neutral-500" data-map-note>Tap the map to drop the pin for the new location. If the map does not load, manual coordinates and current location still work.</p>

        <form method="POST" action="{{ route('admin.attendance.locations.store') }}" data-location-form>
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Location name</label>
                    <input type="text" name="name" id="name" value="{{ old('name') }}" required maxlength="255" placeholder="Main workplace"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <label for="latitude" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Latitude</label>
                    <input type="number" name="latitude" id="latitude" value="{{ old('latitude') }}" required step="any" min="-90" max="90" inputmode="decimal" data-latitude-input
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <label for="longitude" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Longitude</label>
                    <input type="number" name="longitude" id="longitude" value="{{ old('longitude') }}" required step="any" min="-180" max="180" inputmode="decimal" data-longitude-input
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <label for="radius_meters" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Allowed radius (meters)</label>
                    <input type="number" name="radius_meters" id="radius_meters" value="{{ old('radius_meters', 50) }}" required min="10" max="5000" step="1" inputmode="numeric"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                    <p class="mt-1 text-xs text-neutral-500">50m is the default. GPS accuracy helps a little, up to 30m, so it cannot defeat a small radius.</p>
                </div>
                <label class="flex items-center gap-2 self-end pb-2 text-sm text-neutral-700 dark:text-neutral-200">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-neutral-300">
                    Active, employees can clock in here
                </label>
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" data-use-current-location
                    class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                    Use my current location
                </button>
                <button type="submit"
                    class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                    Add location
                </button>
            </div>
            <p class="mt-2 hidden text-sm text-neutral-500" data-location-message></p>
        </form>
    </div>

    <div class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <h2 class="mb-3 text-base font-semibold text-neutral-900 dark:text-neutral-100">Locations</h2>
        @if ($locations->isEmpty())
            <p class="text-sm text-neutral-500">No locations added yet.</p>
        @else
            <div class="divide-y divide-neutral-200 dark:divide-neutral-700">
                @foreach ($locations as $location)
                    <div class="py-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">{{ $location->name }}</p>
                                <p class="text-xs text-neutral-500">
                                    {{ number_format($location->latitude, 7) }}, {{ number_format($location->longitude, 7) }}
                                    &middot; radius {{ $location->radius_meters }}m
                                    &middot; {{ $location->records_count }} records
                                </p>
                            </div>
                            <span class="rounded-full border border-neutral-300 px-2 py-1 text-xs font-medium text-neutral-700 dark:border-neutral-700 dark:text-neutral-200">
                                {{ $location->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.attendance.locations.toggle', $location) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                                    {{ $location->is_active ? 'Deactivate' : 'Activate' }}
                                </button>
                            </form>
                        </div>

                        <details class="mt-3">
                            <summary class="cursor-pointer text-sm font-medium text-neutral-700 dark:text-neutral-200">Edit location</summary>
                            <form method="POST" action="{{ route('admin.attendance.locations.update', $location) }}" class="mt-3" data-location-form>
                                @csrf
                                @method('PUT')
                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div class="sm:col-span-2">
                                        <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Location name</label>
                                        <input type="text" name="name" value="{{ $location->name }}" required maxlength="255"
                                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Latitude</label>
                                        <input type="number" name="latitude" value="{{ $location->latitude }}" required step="any" min="-90" max="90" inputmode="decimal" data-latitude-input
                                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Longitude</label>
                                        <input type="number" name="longitude" value="{{ $location->longitude }}" required step="any" min="-180" max="180" inputmode="decimal" data-longitude-input
                                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                    </div>
                                    <div>
                                        <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Allowed radius (meters)</label>
                                        <input type="number" name="radius_meters" value="{{ $location->radius_meters }}" required min="10" max="5000" step="1" inputmode="numeric"
                                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                                    </div>
                                    <label class="flex items-center gap-2 self-end pb-2 text-sm text-neutral-700 dark:text-neutral-200">
                                        <input type="checkbox" name="is_active" value="1" @checked($location->is_active) class="rounded border-neutral-300">
                                        Active
                                    </label>
                                </div>
                                <div class="mt-4 flex flex-wrap gap-2">
                                    <button type="button" data-use-current-location
                                        class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                                        Use my current location
                                    </button>
                                    <button type="submit"
                                        class="rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                                        Save changes
                                    </button>
                                </div>
                                <p class="mt-2 hidden text-sm text-neutral-500" data-location-message></p>
                            </form>
                        </details>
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

            var startLat = parseFloat(latInput && latInput.value) || 9.005401;
            var startLng = parseFloat(lngInput && lngInput.value) || 38.763611;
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
