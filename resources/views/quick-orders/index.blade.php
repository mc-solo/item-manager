@component('components.layouts.app')
@section('title', __('Quick Orders'))

<div class="mx-auto max-w-4xl p-4 sm:p-6">
    <h1 class="mb-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100">Quick orders</h1>
    <p class="mb-6 text-sm text-neutral-500">For small jobs done on the spot, like a USB copy or a quick file transfer. No order number, no repair status, just register what was done and what was paid.</p>

    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ $errors->first() }}</div>
    @endif

    <div class="mb-6 rounded-xl border border-neutral-200 bg-white p-4 shadow-sm sm:p-6 dark:border-neutral-700 dark:bg-neutral-900">
        <form method="POST" action="{{ route('quick-orders.store') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_180px_auto] sm:items-end">
            @csrf
            <div>
                <label for="description" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">What was done</label>
                <input type="text" name="description" id="description" value="{{ old('description') }}" placeholder="Copied music to USB" required maxlength="255"
                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
            </div>
            <div>
                <label for="amount" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Amount paid (ETB)</label>
                <input type="number" name="amount" id="amount" value="{{ old('amount') }}" placeholder="200" required min="0" step="0.01" inputmode="decimal"
                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
            </div>
            <div>
                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 sm:w-auto dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                    <flux:icon.bolt class="size-5" />
                    Register
                </button>
            </div>
        </form>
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
                    </tr>
                </thead>
                <tbody>
                    @foreach ($quickOrders as $quickOrder)
                        <tr class="border-b border-neutral-100 last:border-0 dark:border-neutral-800">
                            <td class="px-4 py-3 font-medium text-neutral-900 dark:text-neutral-100">{{ $quickOrder->description }}</td>
                            <td class="px-4 py-3 text-neutral-500">{{ $quickOrder->user->name ?? 'Unknown' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap text-neutral-500">{{ $quickOrder->created_at->format('d M Y, h:i A') }}</td>
                            <td class="px-4 py-3 text-right font-medium tabular-nums text-neutral-900 dark:text-neutral-100">{{ number_format($quickOrder->amount, 2) }} ETB</td>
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
                        <p class="font-medium text-neutral-900 dark:text-neutral-100">{{ $quickOrder->description }}</p>
                        <p class="shrink-0 font-semibold tabular-nums text-neutral-900 dark:text-neutral-100">{{ number_format($quickOrder->amount, 2) }} ETB</p>
                    </div>
                    <p class="mt-1 text-sm text-neutral-500">{{ $quickOrder->user->name ?? 'Unknown' }} &middot; {{ $quickOrder->created_at->format('d M Y, h:i A') }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $quickOrders->links() }}
        </div>
    @endif
</div>
@endcomponent
