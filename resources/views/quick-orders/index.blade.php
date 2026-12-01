@component('components.layouts.app')
@section('title', __('Quick Orders'))

<div class="mx-auto max-w-4xl p-4 sm:p-6" x-data="{ deleteId: null, deleteLabel: '' }">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Quick orders</h1>
    <p class="mb-6 text-sm text-neutral-500">For small jobs done on the spot, like a USB copy or a quick file transfer. No order number, no repair status, just register what was done and what was paid.</p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <form method="POST" action="{{ route('quick-orders.store') }}" class="grid grid-cols-1 gap-4">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[180px_1fr]">
                <div>
                    <label for="task_type" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Task type</label>
                    <select name="task_type" id="task_type" required
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                        @foreach (\App\Models\QuickOrder::TASK_TYPES as $taskType)
                            <option value="{{ $taskType }}" @selected(old('task_type', 'USB') === $taskType)>{{ $taskType }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="description" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">What was done</label>
                    <input type="text" name="description" id="description" value="{{ old('description', 'USB cable work') }}" required maxlength="255"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="completed_by_id" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Completed by</label>
                    <select name="completed_by_id" id="completed_by_id" required
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                        @foreach ($users as $listUser)
                            <option value="{{ $listUser->id }}" @selected((int) old('completed_by_id', auth()->id()) === $listUser->id)>{{ $listUser->id === auth()->id() ? 'Me (' . $listUser->name . ')' : $listUser->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="payment_method" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Paid with</label>
                    <select name="payment_method" id="payment_method" required
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                        @foreach (\App\Models\QuickOrder::PAYMENT_METHODS as $method)
                            <option value="{{ $method }}" @selected(old('payment_method', 'Cash') === $method)>{{ $method }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <span class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Amount paid (ETB)</span>
                <div class="flex flex-wrap gap-2" data-amount-buttons>
                    @foreach ([100, 200, 300, 400, 500, 600, 700, 800, 900, 1000] as $preset)
                        <button type="button" data-amount="{{ $preset }}" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-semibold tabular-nums text-neutral-900 hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">{{ $preset }}</button>
                    @endforeach
                </div>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-[180px_auto] sm:items-end">
                <div>
                    <label for="amount" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Custom amount (ETB)</label>
                    <input type="number" name="amount" id="amount" value="{{ old('amount') }}" placeholder="Type any amount" required min="0" step="0.01" inputmode="decimal"
                        class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                </div>
                <div>
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 sm:w-auto dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                        <flux:icon.bolt class="size-5" />
                        Register
                    </button>
                </div>
            </div>
        </form>
        <script>
            (function () {
                var amountInput = document.getElementById('amount');
                var buttons = document.querySelectorAll('[data-amount-buttons] [data-amount]');
                function markSelected(value) {
                    buttons.forEach(function (button) {
                        var active = button.getAttribute('data-amount') === String(value);
                        button.classList.toggle('bg-neutral-900', active);
                        button.classList.toggle('text-white', active);
                        button.classList.toggle('dark:bg-neutral-100', active);
                        button.classList.toggle('dark:text-neutral-900', active);
                    });
                }
                buttons.forEach(function (button) {
                    button.addEventListener('click', function () {
                        amountInput.value = button.getAttribute('data-amount');
                        markSelected(amountInput.value);
                    });
                });
                amountInput.addEventListener('input', function () { markSelected(amountInput.value); });
                markSelected(amountInput.value);
            })();
        </script>
    </div>

    <div class="mb-6 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <p class="text-sm text-neutral-500">Taken today from quick orders</p>
        <p class="mt-1 text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ number_format($todayTotal, 0) }} <span class="text-lg font-medium text-neutral-500 dark:text-neutral-400">ETB</span></p>
    </div>

    @if ($quickOrders->isEmpty())
        <p class="text-sm text-neutral-500">No quick orders yet. The first one you register shows up here.</p>
    @else
        {{-- Quick orders as a table on tablet and up. --}}
        <div class="hidden overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-sm md:block dark:border-neutral-700 dark:bg-neutral-900">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-neutral-200 text-neutral-500 dark:border-neutral-700">
                        <th class="px-4 py-3 font-medium">What was done</th>
                        <th class="px-4 py-3 font-medium">By</th>
                        <th class="px-4 py-3 font-medium">When</th>
                        <th class="px-4 py-3 text-right font-medium">Amount</th>
                        @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_DELETE_QUICK_ORDERS))
                            <th class="px-4 py-3 text-right font-medium"><span class="sr-only">Delete</span></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quickOrders as $quickOrder)
                        <tr class="border-b border-neutral-100 last:border-0 dark:border-neutral-800">
                            <td class="px-4 py-3 font-medium text-neutral-900 dark:text-neutral-100"><span class="mr-2 inline-flex items-center rounded-lg bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">{{ $quickOrder->task_type }}</span>{{ $quickOrder->description }}<span class="ml-2 inline-flex items-center rounded-lg border border-neutral-300 px-2 py-0.5 text-xs font-semibold text-neutral-500 dark:border-neutral-700">{{ $quickOrder->payment_method }}</span></td>
                            <td class="px-4 py-3 text-neutral-500">{{ $quickOrder->completedByName() }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-500">{{ $quickOrder->created_at->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-right font-medium tabular-nums text-neutral-900 dark:text-neutral-100">{{ number_format($quickOrder->amount, 2) }} ETB</td>
                            @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_DELETE_QUICK_ORDERS))
                                <td class="px-4 py-3 text-right">
                                    <button type="button" @click="deleteId = {{ $quickOrder->id }}; deleteLabel = $event.currentTarget.dataset.label" data-label="{{ $quickOrder->description }}" title="Delete quick order" aria-label="Delete quick order" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-red-600 hover:bg-red-50 focus:outline-none dark:text-red-400 dark:hover:bg-red-900/30">
                                        <flux:icon.trash class="size-5" />
                                        <span class="sr-only">Delete quick order</span>
                                    </button>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Quick orders as cards on phones. --}}
        <div class="space-y-3 md:hidden">
            @foreach ($quickOrders as $quickOrder)
                <div class="rounded-xl border border-neutral-200 bg-white p-4 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-medium text-neutral-900 dark:text-neutral-100"><span class="mr-2 inline-flex items-center rounded-lg bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">{{ $quickOrder->task_type }}</span>{{ $quickOrder->description }}</p>
                        <p class="shrink-0 font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">{{ number_format($quickOrder->amount, 2) }} ETB</p>
                    </div>
                    <p class="mt-1 text-sm text-neutral-500">{{ $quickOrder->completedByName() }} &middot; {{ $quickOrder->payment_method }} &middot; {{ $quickOrder->created_at->format('d M Y, h:i A') }}</p>
                    @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_DELETE_QUICK_ORDERS))
                        <button type="button" @click="deleteId = {{ $quickOrder->id }}; deleteLabel = $event.currentTarget.dataset.label" data-label="{{ $quickOrder->description }}" title="Delete quick order" aria-label="Delete quick order" class="mt-3 inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-red-600 hover:bg-red-50 focus:outline-none dark:text-red-400 dark:hover:bg-red-900/30">
                            <flux:icon.trash class="size-5" />
                            <span class="sr-only">Delete quick order</span>
                        </button>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $quickOrders->links() }}
        </div>
    @endif

    {{-- Delete confirmation, same modal style as the order detail page. --}}
    @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_DELETE_QUICK_ORDERS))
    <div x-show="deleteId !== null" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4"
        style="display: none; z-index: 99999;" @keydown.escape.window="deleteId = null">
        <div class="absolute inset-0 bg-black/50" @click="deleteId = null"></div>
        <div class="relative w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-900" style="z-index: 1;">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400">
                    <flux:icon.trash class="size-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-neutral-900 dark:text-neutral-100">Delete quick order?</h2>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-300"><span class="font-bold text-neutral-900 dark:text-neutral-100" x-text="deleteLabel"></span> will be deleted. This cannot be undone.</p>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="deleteId = null"
                    class="w-full rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100 focus:outline-none sm:w-auto dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">Cancel</button>
                <form method="POST" :action="'/quick-orders/' + deleteId" class="w-full sm:w-auto">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none sm:w-auto">Delete</button>
                </form>
            </div>
        </div>
    </div>
    @endif
</div>
@endcomponent
