{{-- Location create/edit form. Expects $action, $method ('POST'/'PUT'),
     $location (nullable), $submitLabel and $withIds (create form only,
     its radius input id is used by the map script). --}}
<form method="POST" action="{{ $action }}" data-location-form class="min-w-0">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
        <div class="min-w-0 sm:col-span-2">
            <label @if ($withIds) for="name" @endif class="att-label">Location name</label>
            <input type="text" name="name" @if ($withIds) id="name" @endif
                value="{{ $location?->name ?? old('name') }}" required maxlength="255" placeholder="Main workplace"
                class="att-input">
        </div>
        <div class="min-w-0">
            <label @if ($withIds) for="latitude" @endif class="att-label">Latitude</label>
            <input type="number" name="latitude" @if ($withIds) id="latitude" @endif
                value="{{ $location?->latitude ?? old('latitude') }}" required step="any" min="-90" max="90" inputmode="decimal" data-latitude-input
                class="att-input tabular-nums">
        </div>
        <div class="min-w-0">
            <label @if ($withIds) for="longitude" @endif class="att-label">Longitude</label>
            <input type="number" name="longitude" @if ($withIds) id="longitude" @endif
                value="{{ $location?->longitude ?? old('longitude') }}" required step="any" min="-180" max="180" inputmode="decimal" data-longitude-input
                class="att-input tabular-nums">
        </div>
        <div class="min-w-0">
            <label @if ($withIds) for="radius_meters" @endif class="att-label">Allowed radius (meters)</label>
            <input type="number" name="radius_meters" @if ($withIds) id="radius_meters" @endif
                value="{{ $location?->radius_meters ?? old('radius_meters', 50) }}" required min="10" max="5000" step="1" inputmode="numeric"
                class="att-input tabular-nums">
            <p class="mt-1 text-xs leading-relaxed text-neutral-500 dark:text-neutral-400">50m is the default. GPS accuracy helps a little, up to 30m, so it cannot defeat a small radius.</p>
        </div>
        <label class="flex min-h-11 cursor-pointer items-center gap-2.5 self-start rounded-lg border border-neutral-300 px-3 py-2 text-sm text-neutral-700 sm:mt-6 dark:border-neutral-700 dark:text-neutral-200">
            <input type="checkbox" name="is_active" value="1" @checked($location?->is_active ?? true)
                class="size-5 shrink-0 rounded border-neutral-300">
            <span>Active, employees can clock in here</span>
        </label>
    </div>
    <div class="mt-4 grid gap-2 sm:grid-cols-2">
        <button type="button" data-use-current-location class="att-btn att-btn-secondary w-full">
            Use my current location
        </button>
        <button type="submit" class="att-btn att-btn-primary w-full">
            {{ $submitLabel }}
        </button>
    </div>
    <p class="mt-2 hidden text-sm leading-relaxed break-words text-neutral-500 dark:text-neutral-400" data-location-message></p>
</form>
