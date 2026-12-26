{{-- Accessories, notes and linked order, shown under the item. --}}
@if ($item->accessoryLabels() || $item->notes || ($item->device && empty($compact)))
    <div class="{{ empty($compact) ? 'space-y-2 border-t border-neutral-100 px-4 py-3 dark:border-neutral-800' : 'mt-1 space-y-1' }}">
        @if ($item->accessoryLabels())
            <p class="flex flex-wrap gap-1.5">
                @foreach ($item->accessoryLabels() as $label)
                    <span class="rounded-md border border-neutral-300 px-1.5 py-0.5 text-xs font-medium text-neutral-600 dark:border-neutral-700 dark:text-neutral-300">{{ $label }}</span>
                @endforeach
            </p>
        @endif
        @if ($item->notes)
            <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ $item->notes }}</p>
        @endif
        @if ($item->device && empty($compact))
            <p class="text-sm text-neutral-500 dark:text-neutral-400">Repair order {{ $item->device->order_number }}</p>
        @endif
        @if (! $item->isInShop() && $item->returnedBy)
            <p class="text-sm text-neutral-500 dark:text-neutral-400">Handed back by {{ $item->returnedBy->name }}{{ $item->returned_at ? ' · ' . $item->returned_at->format('d M Y, h:i A') : '' }}</p>
        @endif
    </div>
@endif
