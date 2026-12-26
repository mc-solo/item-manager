<x-layouts.app :title="__('Edit inventory item')">
    <div class="min-h-screen bg-neutral-50 px-4 py-6 dark:bg-zinc-800 sm:px-6">
        <div class="mx-auto max-w-3xl space-y-5">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">Edit {{ $item->code }}</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ $item->item_name }} · {{ $item->owner_name }} · {{ $item->isInShop() ? 'In shop' : 'Returned' }}</p>
            </div>
            <div class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
                @include('inventory._form', ['action' => route('inventory.update', $item), 'method' => 'PUT', 'submitLabel' => 'Save changes'])
            </div>
        </div>
    </div>
</x-layouts.app>
