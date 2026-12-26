{{-- Shared add/edit form. Photo is compressed in the browser
     before upload: max 1600px, WebP quality 0.82, metadata
     stripped by the canvas re-encode, JPEG fallback. --}}
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-5" id="inventory-form">
    @csrf
    @if (! empty($method)) @method($method) @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-sm text-red-800 dark:border-red-800 dark:bg-red-950 dark:text-red-200">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Photo --}}
    <div>
        <span class="mb-2 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Photo</span>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
            <div class="relative shrink-0">
                <img id="photo-preview" alt="Item photo preview"
                    src="{{ $item->photoUrl() ?? '' }}"
                    class="{{ $item->photoUrl() ? '' : 'hidden' }} h-36 w-36 rounded-xl object-cover">
                <span id="photo-placeholder" class="{{ $item->photoUrl() ? 'hidden' : 'flex' }} h-36 w-36 items-center justify-center rounded-xl bg-neutral-100 text-neutral-400 dark:bg-neutral-800">
                    <flux:icon.camera class="size-10" />
                </span>
            </div>
            <div class="min-w-0 flex-1">
                <label for="photo"
                    class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-neutral-300 bg-white px-4 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-100 focus-within:outline-none dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    <flux:icon.camera class="size-5" />
                    {{ $item->photoUrl() ? 'Replace photo' : 'Take or choose photo' }}
                </label>
                <input type="file" name="photo" id="photo" accept="image/*" class="sr-only">
                <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400">Compressed on this device before upload, so it saves fast and uses little storage.</p>
                <p id="photo-size" class="mt-1 hidden text-sm font-medium tabular-nums text-neutral-700 dark:text-neutral-200" role="status"></p>
                @error('photo')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="item_name" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Item *</label>
            <input type="text" name="item_name" id="item_name" required maxlength="255"
                value="{{ old('item_name', $item->item_name) }}" placeholder="e.g. Samsung Galaxy A14, black"
                class="min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
            @error('item_name')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="owner_name" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Owner *</label>
            <input type="text" name="owner_name" id="owner_name" required maxlength="255"
                value="{{ old('owner_name', $item->owner_name) }}" placeholder="Customer name"
                class="min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
            @error('owner_name')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="owner_phone" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Owner phone</label>
            <input type="tel" name="owner_phone" id="owner_phone" maxlength="30" inputmode="tel"
                value="{{ old('owner_phone', $item->owner_phone) }}" placeholder="09..."
                class="min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
            @error('owner_phone')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="received_at" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Time received</label>
            <input type="datetime-local" name="received_at" id="received_at"
                value="{{ old('received_at', $item->received_at?->format('Y-m-d\TH:i')) }}"
                class="min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
            @error('received_at')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label for="storage_location" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Storage location</label>
            <input type="text" name="storage_location" id="storage_location" maxlength="255"
                value="{{ old('storage_location', $item->storage_location) }}" placeholder="e.g. Shelf 2, box 5"
                class="min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
        </div>
        <div>
            <label for="device_order_number" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Repair order number (optional)</label>
            <input type="text" name="device_order_number" id="device_order_number" maxlength="255"
                value="{{ old('device_order_number', $item->device?->order_number) }}" placeholder="e.g. TPB-00001"
                class="min-h-11 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">
            @error('device_order_number')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
    </div>

    <fieldset>
        <legend class="mb-2 text-sm font-medium text-neutral-700 dark:text-neutral-200">Came with</legend>
        <div class="flex flex-wrap gap-2">
            @foreach (\App\Models\InventoryItem::ACCESSORIES as $key => $label)
                <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-700 transition has-checked:border-neutral-900 has-checked:bg-neutral-900 has-checked:text-white dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:has-checked:border-white dark:has-checked:bg-white dark:has-checked:text-neutral-900">
                    <input type="checkbox" name="accessories[]" value="{{ $key }}"
                        @checked(in_array($key, old('accessories', $item->accessories ?? []), true))
                        class="h-4 w-4 accent-neutral-900 dark:accent-white">
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <div>
        <label for="notes" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Notes</label>
        <textarea name="notes" id="notes" rows="3" maxlength="2000"
            placeholder="Condition at intake, scratches, what the customer said..."
            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900">{{ old('notes', $item->notes) }}</textarea>
        @error('notes')<p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
    </div>

    {{-- Sticky action bar keeps the primary button in thumb reach on phones --}}
    <div class="sticky bottom-4 flex flex-col-reverse gap-2 rounded-xl border border-neutral-200 bg-white/95 p-3 shadow-lg backdrop-blur sm:flex-row sm:justify-end dark:border-neutral-700 dark:bg-neutral-900/95">
        <a href="{{ route('inventory.index') }}"
            class="inline-flex min-h-11 items-center justify-center rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">Cancel</a>
        <button type="submit" id="inventory-submit"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-neutral-900 px-5 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 focus:outline-none disabled:opacity-50 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
            <flux:icon.check class="size-5" />
            {{ $submitLabel }}
        </button>
    </div>
</form>

<script>
(function () {
    var input = document.getElementById('photo');
    var preview = document.getElementById('photo-preview');
    var placeholder = document.getElementById('photo-placeholder');
    var sizeLine = document.getElementById('photo-size');
    var submit = document.getElementById('inventory-submit');
    if (!input) return;

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    }

    function showSize(text) {
        sizeLine.textContent = text;
        sizeLine.classList.remove('hidden');
    }

    // Same compression as the marketplace upload: resize to a max
    // 1600px side and re-encode through canvas as WebP quality
    // 0.82. The canvas re-encode drops EXIF and GPS metadata.
    // Browsers that cannot encode WebP fall back to JPEG 0.82.
    async function compress(file) {
        var bitmap;
        try {
            bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        } catch (e) {
            bitmap = await createImageBitmap(file);
        }
        var maxSide = 1600;
        var scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height));
        var width = Math.round(bitmap.width * scale);
        var height = Math.round(bitmap.height * scale);
        var canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        canvas.getContext('2d').drawImage(bitmap, 0, 0, width, height);
        if (bitmap.close) bitmap.close();

        var blob = await new Promise(function (resolve) { canvas.toBlob(resolve, 'image/webp', 0.82); });
        var type = 'image/webp';
        var ext = 'webp';
        if (!blob || blob.type !== 'image/webp') {
            blob = await new Promise(function (resolve) { canvas.toBlob(resolve, 'image/jpeg', 0.82); });
            type = 'image/jpeg';
            ext = 'jpg';
        }
        if (!blob) return null;
        return {
            file: new File([blob], 'photo.' + ext, { type: type }),
            width: width,
            height: height,
            format: ext === 'webp' ? 'WebP' : 'JPEG'
        };
    }

    input.addEventListener('change', async function () {
        var file = input.files && input.files[0];
        if (!file) return;
        submit.disabled = true;
        showSize('Compressing photo...');
        try {
            var result = await compress(file);
            if (result) {
                var transfer = new DataTransfer();
                transfer.items.add(result.file);
                input.files = transfer.files;
                preview.src = URL.createObjectURL(result.file);
                showSize('Original ' + formatSize(file.size) + ' → compressed ' + formatSize(result.file.size) +
                    ' (' + result.format + ', ' + result.width + '×' + result.height + ')');
            } else {
                preview.src = URL.createObjectURL(file);
                showSize('Original ' + formatSize(file.size) + ' (compression not supported here, uploading as is)');
            }
        } catch (e) {
            // A format this browser cannot decode, like some HEIC
            // files. Keep the original; the server validates it.
            preview.src = URL.createObjectURL(file);
            showSize('Original ' + formatSize(file.size) + ' (could not compress in this browser, uploading as is)');
        }
        preview.classList.remove('hidden');
        placeholder.classList.add('hidden');
        placeholder.classList.remove('flex');
        submit.disabled = false;
    });
})();
</script>
