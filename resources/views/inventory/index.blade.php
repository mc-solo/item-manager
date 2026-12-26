<x-layouts.app :title="__('Inventory')">
    <div class="min-h-screen bg-neutral-50 px-4 py-6 dark:bg-zinc-800 sm:px-6"
        x-data="{ confirmUrl: null, confirmMethod: 'POST', confirmTitle: '', confirmText: '', confirmButton: '', confirmDanger: false }">
        <div class="mx-auto max-w-7xl space-y-5">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-neutral-900 dark:text-white">Inventory</h1>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">Customer items received at the shop. {{ $counts['in_shop'] }} in shop now{{ $counts['overdue'] > 0 ? ', ' . $counts['overdue'] . ' waiting over 7 days' : '' }}.</p>
                </div>
                @if (auth()->user()?->canManageInventory())
                    <a href="{{ route('inventory.create') }}"
                        class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-neutral-700 focus:outline-none dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
                        <flux:icon.plus class="size-5" />
                        Receive item
                    </a>
                @endif
            </div>

            @if (session('success'))
                <div class="rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
            @endif

            {{-- Search and status filter --}}
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <nav class="flex flex-wrap gap-2" aria-label="Inventory status">
                    @foreach (['in_shop' => 'In shop', 'returned' => 'Returned', 'all' => 'All'] as $value => $label)
                        <a href="{{ route('inventory.index', array_filter(['status' => $value, 'q' => $search ?: null])) }}"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border px-4 py-2 text-sm font-medium transition focus:outline-none {{ $status === $value && ! $overdueOnly ? 'border-neutral-900 bg-neutral-900 text-white dark:border-white dark:bg-white dark:text-neutral-900' : 'border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:bg-neutral-800' }}">
                            {{ $label }}
                            <span class="tabular-nums opacity-70">{{ $counts[$value] }}</span>
                        </a>
                    @endforeach
                    @if ($counts['overdue'] > 0)
                        <a href="{{ route('inventory.index', ['status' => 'in_shop', 'overdue' => 1]) }}"
                            class="inline-flex min-h-11 items-center gap-2 rounded-lg border px-4 py-2 text-sm font-medium transition focus:outline-none {{ $overdueOnly ? 'border-amber-600 bg-amber-600 text-white' : 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-950 dark:text-amber-200 dark:hover:bg-amber-900' }}">
                            Over 7 days
                            <span class="tabular-nums opacity-80">{{ $counts['overdue'] }}</span>
                        </a>
                    @endif
                </nav>
                <form method="GET" action="{{ route('inventory.index') }}" class="flex gap-2">
                    <input type="hidden" name="status" value="{{ $status }}">
                    @if ($overdueOnly)<input type="hidden" name="overdue" value="1">@endif
                    <label class="sr-only" for="inventory-search">Search inventory</label>
                    <input type="search" name="q" id="inventory-search" value="{{ $search }}"
                        placeholder="Search code, item, owner or phone"
                        class="min-h-11 w-full min-w-0 flex-1 rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-900 lg:w-72">
                    <button type="submit" class="inline-flex min-h-11 shrink-0 items-center rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 focus:outline-none dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">Search</button>
                </form>
            </div>

            @if ($items->isEmpty())
                <div class="rounded-xl border border-dashed border-neutral-300 bg-white px-6 py-14 text-center dark:border-neutral-700 dark:bg-neutral-900">
                    <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-neutral-100 text-neutral-500 dark:bg-neutral-800 dark:text-neutral-300">
                        <flux:icon.archive-box class="size-6" />
                    </span>
                    <h2 class="mt-4 text-base font-semibold text-neutral-900 dark:text-white">
                        @if ($search)
                            Nothing matches "{{ $search }}"
                        @elseif ($status === 'returned')
                            Nothing returned yet
                        @elseif ($overdueOnly)
                            Nothing waiting over 7 days
                        @else
                            Nothing in the shop right now
                        @endif
                    </h2>
                    <p class="mx-auto mt-1 max-w-sm text-sm text-neutral-500 dark:text-neutral-400">
                        @if ($search)
                            Try the INV code, the owner name, or their phone number.
                        @else
                            When a customer leaves an item, receive it here with a photo so it is easy to find and hand back.
                        @endif
                    </p>
                    @if (auth()->user()?->canManageInventory() && ! $search)
                        <a href="{{ route('inventory.create') }}" class="mt-5 inline-flex min-h-11 items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 focus:outline-none dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
                            <flux:icon.plus class="size-5" /> Receive item
                        </a>
                    @endif
                </div>
            @else
                {{-- Photo cards on phones and tablets; the table needs
                     about 970px plus the sidebar, so it only takes over
                     at xl where it fits without squeezing. --}}
                <div class="grid gap-3 sm:grid-cols-2 xl:hidden">
                    @foreach ($items as $item)
                        <article class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                            <div class="flex gap-4 p-4">
                                @if ($item->photoUrl())
                                    <img src="{{ $item->photoUrl() }}" alt="Photo of {{ $item->item_name }}" class="h-20 w-20 shrink-0 rounded-lg object-cover" loading="lazy">
                                @else
                                    <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-400 dark:bg-neutral-800">
                                        <flux:icon.photo class="size-8" />
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">{{ $item->code }}</span>
                                        @if ($item->isOverdue())
                                            <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-200">{{ $item->daysInShop() }} days in shop</span>
                                        @elseif (! $item->isInShop())
                                            <span class="rounded-md bg-neutral-100 px-1.5 py-0.5 text-xs font-semibold text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">Returned</span>
                                        @endif
                                    </div>
                                    <h2 class="mt-1.5 truncate font-semibold text-neutral-900 dark:text-white">{{ $item->item_name }}</h2>
                                    <p class="truncate text-sm text-neutral-500 dark:text-neutral-400">{{ $item->owner_name }}{{ $item->owner_phone ? ' · ' . $item->owner_phone : '' }}</p>
                                    <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Received {{ $item->received_at->format('d M Y, h:i A') }}</p>
                                    @if ($item->storage_location)
                                        <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ $item->storage_location }}</p>
                                    @endif
                                </div>
                            </div>
                            @include('inventory._item-details', ['item' => $item])
                            @include('inventory._item-actions', ['item' => $item])
                        </article>
                    @endforeach
                </div>

                {{-- Table on desktop --}}
                <div class="hidden overflow-x-auto rounded-xl border border-neutral-200 bg-white shadow-sm xl:block dark:border-neutral-700 dark:bg-neutral-900">
                    <table class="w-full text-left text-sm">
                        <thead>
                            <tr class="border-b border-neutral-200 text-neutral-500 dark:border-neutral-700 dark:text-neutral-400">
                                <th class="px-4 py-3 font-medium">Item</th>
                                <th class="px-4 py-3 font-medium">Owner</th>
                                <th class="px-4 py-3 font-medium">Received</th>
                                <th class="px-4 py-3 font-medium">Location</th>
                                <th class="px-4 py-3 font-medium">Status</th>
                                <th class="px-4 py-3 text-right font-medium"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                                <tr class="border-b border-neutral-100 align-top last:border-0 dark:border-neutral-800">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-3">
                                            @if ($item->photoUrl())
                                                <img src="{{ $item->photoUrl() }}" alt="Photo of {{ $item->item_name }}" class="h-12 w-12 shrink-0 rounded-lg object-cover" loading="lazy">
                                            @else
                                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-400 dark:bg-neutral-800">
                                                    <flux:icon.photo class="size-6" />
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $item->item_name }}</p>
                                                <p class="text-xs tabular-nums text-neutral-500 dark:text-neutral-400">{{ $item->code }}{{ $item->device ? ' · Order ' . $item->device->order_number : '' }}</p>
                                                @include('inventory._item-details', ['item' => $item, 'compact' => true])
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $item->owner_name }}</p>
                                        @if ($item->owner_phone)<p class="tabular-nums text-neutral-500 dark:text-neutral-400">{{ $item->owner_phone }}</p>@endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-neutral-500 dark:text-neutral-400">
                                        {{ $item->received_at->format('d M Y') }}<br>
                                        <span class="text-xs">{{ $item->received_at->format('h:i A') }}{{ $item->receivedBy ? ' · by ' . $item->receivedBy->name : '' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-500 dark:text-neutral-400">{{ $item->storage_location ?: '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3">
                                        @if ($item->isOverdue())
                                            <span class="rounded-md bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950 dark:text-amber-200">In shop · {{ $item->daysInShop() }} days</span>
                                        @elseif ($item->isInShop())
                                            <span class="rounded-md bg-neutral-100 px-2 py-1 text-xs font-semibold text-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">In shop</span>
                                        @else
                                            <span class="rounded-md bg-neutral-100 px-2 py-1 text-xs font-semibold text-neutral-500 dark:bg-neutral-800 dark:text-neutral-400">Returned {{ $item->returned_at?->format('d M Y') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @include('inventory._item-actions', ['item' => $item, 'compact' => true])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>{{ $items->links() }}</div>
            @endif
        </div>

        {{-- One confirmation modal for return, reopen and delete --}}
        <div x-show="confirmUrl !== null" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4"
            style="display: none; z-index: 99999;" @keydown.escape.window="confirmUrl = null">
            <div class="absolute inset-0 bg-black/50" @click="confirmUrl = null"></div>
            <div class="relative w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-900" style="z-index: 1;">
                <h2 class="text-lg font-bold text-neutral-900 dark:text-neutral-100" x-text="confirmTitle"></h2>
                <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-300" x-text="confirmText"></p>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" @click="confirmUrl = null"
                        class="min-h-11 w-full rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100 focus:outline-none sm:w-auto dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">Cancel</button>
                    <form method="POST" :action="confirmUrl" class="w-full sm:w-auto">
                        @csrf
                        <input type="hidden" name="_method" :value="confirmMethod">
                        <button type="submit" x-text="confirmButton"
                            :class="confirmDanger ? 'bg-red-600 hover:bg-red-700 text-white' : 'bg-neutral-900 hover:bg-neutral-700 text-white dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200'"
                            class="min-h-11 w-full rounded-lg px-4 py-2 text-sm font-semibold transition focus:outline-none sm:w-auto"></button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
