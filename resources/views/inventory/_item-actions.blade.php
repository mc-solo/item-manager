{{-- Edit / return / reopen / delete, gated by permission. --}}
@php
    $canManage = auth()->user()?->canManageInventory();
    $canDelete = auth()->user()?->isAdmin();
    $returnText = $item->code . ' (' . $item->item_name . ') will be marked handed back to ' . $item->owner_name . '.';
    $reopenText = $item->code . ' (' . $item->item_name . ') will be marked in shop again.';
    $deleteText = $item->code . ' (' . $item->item_name . ') and its photo will be deleted. This cannot be undone.';
@endphp
@if ($canManage || $canDelete)
    <div class="{{ empty($compact) ? 'flex flex-wrap gap-2 border-t border-neutral-100 px-4 py-3 dark:border-neutral-800' : 'flex justify-end gap-1' }}">
        @if ($canManage)
            @if ($item->isInShop())
                <button type="button"
                    @click="confirmUrl = '{{ route('inventory.return', $item) }}'; confirmMethod = 'POST'; confirmDanger = false; confirmTitle = 'Mark as returned?'; confirmText = {{ \Illuminate\Support\Js::from($returnText) }}; confirmButton = 'Mark returned'"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-lg bg-neutral-900 px-3 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 focus:outline-none dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
                    <flux:icon.check class="size-4" /> Returned
                </button>
            @else
                <button type="button"
                    @click="confirmUrl = '{{ route('inventory.reopen', $item) }}'; confirmMethod = 'POST'; confirmDanger = false; confirmTitle = 'Back in shop?'; confirmText = {{ \Illuminate\Support\Js::from($reopenText) }}; confirmButton = 'Back in shop'"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">
                    <flux:icon.arrow-uturn-left class="size-4" /> Reopen
                </button>
            @endif
            <a href="{{ route('inventory.edit', $item) }}"
                class="inline-flex min-h-11 items-center gap-1.5 rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">
                <flux:icon.pencil-square class="size-4" /> Edit
            </a>
        @endif
        @if ($canDelete)
            <button type="button" title="Delete {{ $item->code }}" aria-label="Delete {{ $item->code }}"
                @click="confirmUrl = '{{ route('inventory.destroy', $item) }}'; confirmMethod = 'DELETE'; confirmDanger = true; confirmTitle = 'Delete inventory item?'; confirmText = {{ \Illuminate\Support\Js::from($deleteText) }}; confirmButton = 'Delete'"
                class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-lg text-red-600 transition hover:bg-red-50 focus:outline-none dark:text-red-400 dark:hover:bg-red-900/30">
                <flux:icon.trash class="size-5" />
                <span class="sr-only">Delete {{ $item->code }}</span>
            </button>
        @endif
    </div>
@endif
