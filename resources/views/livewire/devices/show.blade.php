@component('components.layouts.app')
@section('title', __('Device Details'))

@php
    $statusColors = [
        'pending' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
        'in_progress' => 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200',
        'completed' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
        'cancelled' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200',
        'delivered' => 'bg-teal-100 dark:bg-teal-900 text-teal-800 dark:text-teal-200',
    ];
    $paidTotal = $device->transaction->sum('amount');
    $remaining = max(0, (float) $device->amount - (float) $paidTotal);
@endphp

<div class="max-w-3xl mx-auto p-4 sm:p-6" x-data="{ showDelete: false }">
    @if (session('success'))
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-2 text-sm text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100">{{ $errors->first() }}</div>
    @endif
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-neutral-100">{{ $device->order_number }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-neutral-500 dark:text-neutral-400">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $statusColors[$device->repair_status] ?? 'bg-gray-100 text-gray-800' }}">
                    {{ ucfirst(str_replace('_', ' ', $device->repair_status)) }}
                </span>
                <span>{{ number_format((float) $device->amount, 2) }} ETB</span>
                <span>&middot; {{ $device->created_at->format('Y-m-d H:i') }}</span>
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('device.print', $device) }}" target="_blank"
                class="inline-flex items-center gap-2 px-3 py-2 bg-neutral-900 text-white rounded-lg shadow hover:bg-neutral-700 text-sm font-semibold transition dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200"><flux:icon.printer class="size-4" />Print</a>
            @can('update', $device)
            <a href="{{ route('device.edit', $device) }}"
                class="inline-flex items-center gap-2 px-3 py-2 bg-neutral-200 text-neutral-900 hover:bg-neutral-300 rounded-lg shadow text-sm font-semibold transition dark:bg-neutral-700 dark:text-white dark:hover:bg-neutral-600"><flux:icon.pencil-square class="size-4" />Edit</a>
            @endcan
            @can('delete', $device)
            <button type="button" @click="showDelete = true"
                class="inline-flex items-center gap-2 px-3 py-2 bg-red-600 text-white rounded-lg shadow hover:bg-red-700 text-sm font-semibold transition cursor-pointer"><flux:icon.trash class="size-4" />Delete</button>
            @endcan
        </div>
    </div>

    {{-- Quick status actions, so the common move does not need the edit form. --}}
    <div class="mb-6 flex flex-wrap gap-2">
        @if ($device->repair_status === 'pending')
            @can('update', $device)
            <form method="POST" action="{{ route('device.status', $device) }}">
                @csrf
                <input type="hidden" name="repair_status" value="in_progress">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200"><flux:icon.play class="size-4" />Start repair</button>
            </form>
            @endcan
        @endif
        @if ($device->repair_status === 'in_progress')
            @can('complete', $device)
            <form method="POST" action="{{ route('device.complete', $device) }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200"><flux:icon.check-circle class="size-4" />Mark completed</button>
            </form>
            @endcan
        @endif
        @if ($device->repair_status === 'completed')
            @can('update', $device)
            <form method="POST" action="{{ route('device.status', $device) }}">
                @csrf
                <input type="hidden" name="repair_status" value="delivered">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200"><flux:icon.check-circle class="size-4" />Mark delivered</button>
            </form>
            @endcan
        @endif
        @if (in_array($device->repair_status, ['pending', 'in_progress']))
            @can('update', $device)
            <form method="POST" action="{{ route('device.status', $device) }}">
                @csrf
                <input type="hidden" name="repair_status" value="cancelled">
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">Cancel order</button>
            </form>
            @endcan
        @endif
    </div>

    @if (session('order_created'))
        <div
            class="mb-6 rounded-xl border border-neutral-300 bg-neutral-100 px-4 py-4 dark:border-neutral-700 dark:bg-neutral-800">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-medium text-neutral-900 dark:text-neutral-100">Order added successfully.</p>
                <div class="flex items-center gap-2">
                    <a href="{{ route('devices.index') }}"
                        class="inline-flex items-center rounded-lg bg-neutral-900 px-3 py-2 text-sm font-semibold text-white transition hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">
                        Back to Devices
                    </a>
                    <a href="{{ route('devices.index', ['open_create' => 1]) }}"
                        class="inline-flex items-center rounded-lg border border-neutral-300 px-3 py-2 text-sm font-semibold text-neutral-900 transition hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-100 dark:hover:bg-neutral-800">
                        Add Another Order
                    </a>
                </div>
            </div>
        </div>
    @endif
    <div class="bg-neutral-100 dark:bg-neutral-900 rounded-xl shadow-lg p-6 mb-6">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Order Number</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->order_number }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Client Name</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->client_name }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Client Number</dt>
                <dd class="text-neutral-900 dark:text-neutral-100"><a href="tel:{{ $device->client_number }}" class="underline underline-offset-2 hover:text-neutral-600 dark:hover:text-neutral-300">{{ $device->client_number }}</a></dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Device Type</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ ucfirst($device->device_type) }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Device Model</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->device_model }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Amount to Pay</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ number_format((float) $device->amount, 2) }} ETB</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Serial Number</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->serial_number ?? '-' }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">IMEI</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->imei ?? '-' }}</dd>
            </div>
            <div class="md:col-span-2">
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Issue Description</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->issue_description ?? '-' }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Repair Status</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">
                    <span
                        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $statusColors[$device->repair_status] ?? 'bg-gray-100 text-gray-800' }}">
                        {{ ucfirst(str_replace('_', ' ', $device->repair_status)) }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Assigned To</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->assignedTechnician ? $device->assignedTechnician->name . ' (' . \App\Models\User::roleLabel($device->assignedTechnician->role) . ')' : 'Unassigned' }}</dd>
            </div>
            <div>
                <dt class="font-medium text-neutral-700 dark:text-neutral-200">Received At</dt>
                <dd class="text-neutral-900 dark:text-neutral-100">{{ $device->created_at->format('Y-m-d H:i') }}</dd>
            </div>
        </dl>
    </div>
    <div class="bg-neutral-50 dark:bg-neutral-800 rounded-xl shadow p-6 mb-6">
        <h2 class="text-lg font-semibold mb-4 text-neutral-900 dark:text-neutral-100">Payments</h2>
        <dl class="divide-y divide-neutral-100 dark:divide-neutral-800">
            <div class="flex items-center justify-between py-3">
                <dt class="text-sm text-neutral-500 dark:text-neutral-400">Total to pay</dt>
                <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format((float) $device->amount, 2) }} ETB</dd>
            </div>
            <div class="flex items-center justify-between py-3">
                <dt class="text-sm text-neutral-500 dark:text-neutral-400">Paid so far</dt>
                <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format((float) $paidTotal, 2) }} ETB</dd>
            </div>
            <div class="flex items-center justify-between py-3">
                <dt class="text-sm text-neutral-500 dark:text-neutral-400">Remaining</dt>
                <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($remaining, 2) }} ETB</dd>
            </div>
        </dl>
        @if($device->transaction->count())
            <ul class="mt-2 space-y-3">
                @foreach($device->transaction as $transaction)
                    <li class="flex items-center justify-between border-l-4 border-neutral-300 pl-4 dark:border-neutral-700">
                        <span class="font-medium text-neutral-800 dark:text-neutral-200">{{ ucfirst($transaction->type) }}@if ($transaction->payment_method) &middot; {{ $transaction->payment_method }}@endif</span>
                        <span class="text-sm tabular-nums text-neutral-900 dark:text-neutral-100">{{ number_format((float) $transaction->amount, 2) }} ETB</span>
                        <span class="text-xs text-neutral-500">{{ $transaction->created_at->format('Y-m-d H:i') }}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-2 text-sm text-neutral-500">No payments recorded yet.</p>
        @endif
        @can('update', $device)
            @if ($remaining > 0)
                <form method="POST" action="{{ route('device.payments.store', $device) }}" class="mt-4 grid grid-cols-1 gap-3 border-t border-neutral-200 pt-4 sm:grid-cols-[1fr_140px_140px_auto] sm:items-end dark:border-neutral-700">
                    @csrf
                    <div>
                        <label for="payment_amount" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Record a payment (ETB)</label>
                        <input type="number" name="amount" id="payment_amount" value="{{ number_format($remaining, 2, '.', '') }}" required min="0.01" step="0.01" inputmode="decimal"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                    </div>
                    <div>
                        <label for="payment_type" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Type</label>
                        <select name="type" id="payment_type" required
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                            <option value="cash">Cash</option>
                            <option value="deposit">Deposit</option>
                        </select>
                    </div>
                    <div>
                        <label for="payment_method" class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">Paid with</label>
                        <select name="payment_method" id="payment_method" required
                            class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                            @foreach (\App\Models\QuickOrder::PAYMENT_METHODS as $method)
                                <option value="{{ $method }}">{{ $method }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-semibold text-white hover:bg-neutral-700 dark:bg-neutral-100 dark:text-neutral-900 dark:hover:bg-neutral-200">Record payment</button>
                </form>
            @else
                <p class="mt-4 text-sm font-medium text-neutral-900 dark:text-neutral-100">Fully paid.</p>
            @endif
        @endcan
    </div>
    <div class="bg-neutral-50 dark:bg-neutral-800 rounded-xl shadow p-6">
        <h2 class="text-lg font-semibold mb-4 text-neutral-900 dark:text-neutral-100">Progress Logs</h2>
        @if($device->progressLogs->count())
            <ul class="space-y-4">
                @foreach($device->progressLogs as $log)
                    <li
                        class="border-l-4 pl-4 {{ $log->status == 'completed' ? 'border-neutral-900 dark:border-neutral-100' : 'border-neutral-300 dark:border-neutral-700' }}">
                        <div class="flex justify-between items-center">
                            <span
                                class="font-medium text-neutral-800 dark:text-neutral-200">{{ $log->progress_description }}</span>
                            <span
                                class="text-xs px-2 py-1 rounded {{ 'bg-neutral-200 text-neutral-800 dark:bg-neutral-700 dark:text-neutral-100' }}">
                                {{ ucfirst(str_replace('_', ' ', $log->status)) }}
                            </span>
                        </div>
                        <div class="text-xs text-neutral-500 mt-1">{{ $log->created_at->format('Y-m-d H:i') }}</div>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-neutral-500">No progress logs yet.</p>
        @endif
    </div>

    {{-- Delete confirmation, same modal style as the devices list. --}}
    @can('delete', $device)
    <div x-show="showDelete" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4"
        style="display: none; z-index: 99999;" @keydown.escape.window="showDelete = false">
        <div class="absolute inset-0 bg-black/50" @click="showDelete = false"></div>
        <div class="relative w-full max-w-sm rounded-xl bg-white p-6 shadow-xl dark:bg-neutral-900" style="z-index: 1;">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600 dark:bg-red-900/40 dark:text-red-400">
                    <flux:icon.trash class="size-5" />
                </span>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-neutral-900 dark:text-neutral-100">Delete order?</h2>
                    <p class="mt-1 text-sm text-neutral-600 dark:text-neutral-300">Order <span class="font-bold text-neutral-900 dark:text-neutral-100">{{ $device->order_number }}</span> will be deleted. This cannot be undone.</p>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" @click="showDelete = false"
                    class="w-full rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium text-neutral-700 hover:bg-neutral-100 focus:outline-none sm:w-auto dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800">Cancel</button>
                <form method="POST" action="{{ route('device.destroy', $device) }}" class="w-full sm:w-auto">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none sm:w-auto">Delete</button>
                </form>
            </div>
        </div>
    </div>
    @endcan
</div>
@endcomponent
