<x-layouts.app :title="__('Dashboard')">
    @php
        $openCount = $pendingCount + $inProgressCount;
    @endphp
    <div class="min-h-screen bg-neutral-50 px-4 py-6 dark:bg-zinc-800 sm:px-6">
        <div class="mx-auto max-w-7xl space-y-6">
            <!-- Page header -->
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ now()->format('l, F j, Y') }} &middot; {{ $totalDevices }} orders in total</p>
                </div>
                <a href="{{ route('devices.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-neutral-700 focus:outline-none dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">
                    Go to Orders
                    <flux:icon.arrow-right class="size-4" />
                </a>
            </div>

            <!-- Tier 1: KPI cards, one idea per card -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('devices.index') }}" class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Total orders</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            <flux:icon.device-phone-mobile class="size-5" />
                        </span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ $totalDevices }}</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">All orders ever received</p>
                </a>

                <a href="{{ route('devices.index', ['status' => 'pending']) }}" class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Open orders</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            <flux:icon.clock class="size-5" />
                        </span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ $openCount }}</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ $pendingCount }} pending &middot; {{ $inProgressCount }} in progress</p>
                </a>

                <a href="{{ route('devices.index', ['status' => 'completed']) }}" class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Completed</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            <flux:icon.check-circle class="size-5" />
                        </span>
                    </div>
                    <p class="mt-4 text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ $completedCount }}</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ $deliveredCount }} delivered &middot; {{ $cancelledCount }} cancelled</p>
                </a>

                <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Income, completed</p>
                        <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            <flux:icon.banknotes class="size-5" />
                        </span>
                    </div>
                    <p class="mt-4 truncate text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ number_format($totalCompletedAmount, 0) }} <span class="text-lg font-medium text-neutral-500 dark:text-neutral-400">ETB</span></p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ number_format($completedThisMonthAmount, 0) }} ETB this month</p>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">{{ number_format($quickOrdersThisMonthTotal, 0) }} ETB from quick orders this month</p>
                </div>
            </div>

            <!-- Inventory custody log indicator -->
            @isset($inventoryInShopCount)
            <a href="{{ route('inventory.index') }}" class="block rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                            <flux:icon.archive-box class="size-5" />
                        </span>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Inventory</p>
                            <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Customer items in the shop</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-6 sm:gap-10">
                        <div class="text-right">
                            <p class="text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ $inventoryInShopCount }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">In shop now</p>
                        </div>
                        <div class="text-right">
                            <p class="text-3xl font-semibold tabular-nums tracking-tight text-neutral-900 dark:text-white">{{ $inventoryReceivedTodayCount }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500 dark:text-neutral-400">Received today</p>
                        </div>
                        <div class="text-right">
                            <p class="text-3xl font-semibold tabular-nums tracking-tight {{ $inventoryOverdueCount > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-neutral-900 dark:text-white' }}">{{ $inventoryOverdueCount }}</p>
                            <p class="mt-0.5 text-xs {{ $inventoryOverdueCount > 0 ? 'font-medium text-amber-600 dark:text-amber-400' : 'text-neutral-500 dark:text-neutral-400' }}">Over 7 days</p>
                        </div>
                    </div>
                </div>
            </a>
            @endisset

            <!-- Reports: daily payments by method, then the weekly per-person report -->
            <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-white">Daily report</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ $reportDate->format('l, F j, Y') }} &middot; money actually paid that day, split by how it was paid</p>
                    </div>
                    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('dashboard', ['report_date' => $reportDate->copy()->subDay()->format('Y-m-d')]) }}" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:hover:bg-neutral-800" aria-label="Previous day">&larr;</a>
                        <input type="date" name="report_date" value="{{ $reportDate->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" class="rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-800">
                        <button type="submit" class="rounded-lg bg-neutral-900 px-3 py-2 text-sm font-medium text-white transition hover:bg-neutral-700 focus:outline-none dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200">Show</button>
                        @if ($reportDate->format('Y-m-d') !== today()->format('Y-m-d'))
                            <a href="{{ route('dashboard') }}" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:hover:bg-neutral-800">Today</a>
                        @endif
                        @if ($reportDate->format('Y-m-d') < today()->format('Y-m-d'))
                            <a href="{{ route('dashboard', ['report_date' => $reportDate->copy()->addDay()->format('Y-m-d')]) }}" class="rounded-lg border border-neutral-300 px-3 py-2 text-sm font-medium transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:hover:bg-neutral-800" aria-label="Next day">&rarr;</a>
                        @endif
                    </form>
                </div>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                    <div class="overflow-x-auto lg:col-span-3">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-neutral-200 dark:border-neutral-800">
                                    <th class="py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Paid with</th>
                                    <th class="py-3 text-right text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Payments</th>
                                    <th class="py-3 text-right text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($dailyPaymentsByMethod as $row)
                                    <tr class="border-b border-neutral-100 transition-colors last:border-0 hover:bg-neutral-50 dark:border-neutral-800/60 dark:hover:bg-neutral-800/50">
                                        <td class="py-4 pr-4 font-medium text-neutral-900 dark:text-white">{{ $row['method'] }}</td>
                                        <td class="py-4 pr-4 text-right tabular-nums text-neutral-900 dark:text-white">{{ $row['jobs'] }}</td>
                                        <td class="py-4 text-right tabular-nums text-neutral-900 dark:text-white">{{ number_format($row['amount'], 0) }} ETB</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t border-neutral-200 dark:border-neutral-800">
                                    <td class="py-4 pr-4 font-semibold text-neutral-900 dark:text-white">Total paid</td>
                                    <td class="py-4 pr-4 text-right tabular-nums text-neutral-900 dark:text-white">{{ $dailyPaymentsCount }}</td>
                                    <td class="py-4 text-right font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($dailyPaymentsTotal, 0) }} ETB</td>
                                </tr>
                            </tfoot>
                        </table>
                        <p class="mt-2 text-xs text-neutral-400 dark:text-neutral-500">Repair payments and quick orders are counted together.</p>
                    </div>
                    <dl class="divide-y divide-neutral-100 dark:divide-neutral-800 lg:col-span-2">
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-sm text-neutral-500 dark:text-neutral-400">Received</dt>
                            <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ $dailyReceived }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-sm text-neutral-500 dark:text-neutral-400">Completed</dt>
                            <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ $dailyCompleted }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-sm text-neutral-500 dark:text-neutral-400">Completed income</dt>
                            <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($dailyCompletedAmount, 0) }} ETB</dd>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-sm text-neutral-500 dark:text-neutral-400">Payments recorded</dt>
                            <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ $dailyPaymentsCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between py-3">
                            <dt class="text-sm text-neutral-500 dark:text-neutral-400">Payments total</dt>
                            <dd class="text-base font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($dailyPaymentsTotal, 0) }} ETB</dd>
                        </div>
                    </dl>
                </div>
            </div>

            @can('manage-users')
            @isset($weeklyReport)
            <!-- Weekly report: who completed what money this week, for commission -->
            <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="mb-4 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-white">Weekly report</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">{{ $weeklyReportStart->format('D j M') }} &ndash; {{ $weeklyReportEnd->format('D j M Y') }} &middot; completed repairs by assigned technician, plus quick orders by who did them</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <flux:icon.banknotes class="size-5" />
                    </span>
                </div>
                @if ($weeklyReport->isNotEmpty())
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-neutral-200 dark:border-neutral-800">
                                <th class="py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Person</th>
                                <th class="py-3 text-right text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Completed repairs</th>
                                <th class="py-3 text-right text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Quick orders</th>
                                <th class="py-3 text-right text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($weeklyReport as $row)
                                <tr class="border-b border-neutral-100 transition-colors last:border-0 hover:bg-neutral-50 dark:border-neutral-800/60 dark:hover:bg-neutral-800/50">
                                    <td class="py-4 pr-4">
                                        <p class="font-medium text-neutral-900 dark:text-white">{{ $row['name'] }}</p>
                                        @if ($row['role'])
                                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $row['role'] }}</p>
                                        @endif
                                    </td>
                                    <td class="py-4 pr-4 text-right tabular-nums text-neutral-900 dark:text-white">
                                        {{ number_format($row['repair_amount'], 0) }} ETB
                                        <span class="block text-xs text-neutral-500 dark:text-neutral-400">{{ $row['repair_jobs'] }} {{ $row['repair_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                    </td>
                                    <td class="py-4 pr-4 text-right tabular-nums text-neutral-900 dark:text-white">
                                        {{ number_format($row['quick_amount'], 0) }} ETB
                                        <span class="block text-xs text-neutral-500 dark:text-neutral-400">{{ $row['quick_jobs'] }} {{ $row['quick_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                    </td>
                                    <td class="py-4 text-right font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($row['total_amount'], 0) }} ETB</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t border-neutral-200 dark:border-neutral-800">
                                <td class="py-4 pr-4 font-semibold text-neutral-900 dark:text-white">Total this week</td>
                                <td class="py-4 pr-4 text-right tabular-nums text-neutral-900 dark:text-white">
                                    {{ number_format($weeklyReportTotals['repair_amount'], 0) }} ETB
                                    <span class="block text-xs font-normal text-neutral-500 dark:text-neutral-400">{{ $weeklyReportTotals['repair_jobs'] }} {{ $weeklyReportTotals['repair_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                </td>
                                <td class="py-4 pr-4 text-right tabular-nums text-neutral-900 dark:text-white">
                                    {{ number_format($weeklyReportTotals['quick_amount'], 0) }} ETB
                                    <span class="block text-xs font-normal text-neutral-500 dark:text-neutral-400">{{ $weeklyReportTotals['quick_jobs'] }} {{ $weeklyReportTotals['quick_jobs'] === 1 ? 'job' : 'jobs' }}</span>
                                </td>
                                <td class="py-4 text-right font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($weeklyReportTotals['total_amount'], 0) }} ETB</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="space-y-3 md:hidden">
                    @foreach ($weeklyReport as $row)
                        <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-4 dark:border-neutral-800 dark:bg-neutral-800/50">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium text-neutral-900 dark:text-white">{{ $row['name'] }}</p>
                                    @if ($row['role'])
                                        <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $row['role'] }}</p>
                                    @endif
                                </div>
                                <p class="text-right font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($row['total_amount'], 0) }} ETB</p>
                            </div>
                            <dl class="mt-3 space-y-2 border-t border-neutral-200 pt-4 dark:border-neutral-700">
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <dt class="text-neutral-500 dark:text-neutral-400">Completed repairs</dt>
                                    <dd class="text-right tabular-nums text-neutral-900 dark:text-white">{{ number_format($row['repair_amount'], 0) }} ETB <span class="text-xs text-neutral-500 dark:text-neutral-400">&middot; {{ $row['repair_jobs'] }} {{ $row['repair_jobs'] === 1 ? 'job' : 'jobs' }}</span></dd>
                                </div>
                                <div class="flex items-baseline justify-between gap-3 text-sm">
                                    <dt class="text-neutral-500 dark:text-neutral-400">Quick orders</dt>
                                    <dd class="text-right tabular-nums text-neutral-900 dark:text-white">{{ number_format($row['quick_amount'], 0) }} ETB <span class="text-xs text-neutral-500 dark:text-neutral-400">&middot; {{ $row['quick_jobs'] }} {{ $row['quick_jobs'] === 1 ? 'job' : 'jobs' }}</span></dd>
                                </div>
                            </dl>
                        </div>
                    @endforeach
                    <div class="rounded-lg border border-neutral-200 bg-neutral-100 p-4 dark:border-neutral-800 dark:bg-neutral-800">
                        <div class="flex items-baseline justify-between gap-3">
                            <p class="font-semibold text-neutral-900 dark:text-white">Total this week</p>
                            <p class="text-right font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($weeklyReportTotals['total_amount'], 0) }} ETB</p>
                        </div>
                        <dl class="mt-2 space-y-2 border-t border-neutral-200 pt-2 dark:border-neutral-700">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <dt class="text-neutral-500 dark:text-neutral-400">Completed repairs</dt>
                                <dd class="text-right tabular-nums text-neutral-900 dark:text-white">{{ number_format($weeklyReportTotals['repair_amount'], 0) }} ETB <span class="text-xs text-neutral-500 dark:text-neutral-400">&middot; {{ $weeklyReportTotals['repair_jobs'] }} {{ $weeklyReportTotals['repair_jobs'] === 1 ? 'job' : 'jobs' }}</span></dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <dt class="text-neutral-500 dark:text-neutral-400">Quick orders</dt>
                                <dd class="text-right tabular-nums text-neutral-900 dark:text-white">{{ number_format($weeklyReportTotals['quick_amount'], 0) }} ETB <span class="text-xs text-neutral-500 dark:text-neutral-400">&middot; {{ $weeklyReportTotals['quick_jobs'] }} {{ $weeklyReportTotals['quick_jobs'] === 1 ? 'job' : 'jobs' }}</span></dd>
                            </div>
                        </dl>
                    </div>
                </div>
                @else
                    <p class="py-2 text-sm text-neutral-500 dark:text-neutral-400">No completed work this week yet.</p>
                @endif
            </div>
            @endisset
            @endcan

            <!-- Completed income chart, this week, Monday to Sunday -->
            <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-white">Completed income</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">This week, Monday to Sunday, ETB from completed repairs and quick orders</p>
                    </div>
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <flux:icon.chart-bar class="size-5" />
                    </span>
                </div>
                @if ($weekDays->sum('amount') > 0)
                <div class="mt-6 flex h-56 items-end gap-3 border-b border-neutral-200 dark:border-neutral-800">
                    @foreach ($weekDays as $day)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                            @if ($day['amount'] > 0)
                                <span class="text-xs tabular-nums text-neutral-500 dark:text-neutral-400">{{ number_format($day['amount'], 0) }}</span>
                            @else
                                <span class="text-xs text-neutral-300 dark:text-neutral-700">0</span>
                            @endif
                            <div class="flex w-full max-w-10 flex-1 items-end">
                                <div class="w-full rounded-t-md bg-neutral-900 transition-all duration-500 dark:bg-white" style="height: {{ max(2, round($day['amount'] / $weekMax * 100)) }}%"></div>
                            </div>
                            <span class="pb-3 text-xs text-neutral-500 dark:text-neutral-400">{{ $day['label'] }}</span>
                        </div>
                    @endforeach
                </div>
                @else
                <div class="mt-6 flex h-56 flex-col items-center justify-center gap-2 rounded-xl bg-neutral-50 text-center dark:bg-neutral-800/50">
                    <flux:icon.chart-bar class="size-8 text-neutral-400" />
                    <p class="text-sm font-medium text-neutral-700 dark:text-neutral-200">No completed income this week</p>
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">Mark an order as completed and it will show up here.</p>
                </div>
                @endif
            </div>

            @can('manage-users')
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-xl border border-neutral-200 bg-white p-5 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">
                        <flux:icon.users class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-white">Users</h2>
                        <p class="text-sm text-neutral-500 dark:text-neutral-400">{{ $totalUsers ?? 0 }} users &middot; {{ $adminCount ?? 0 }} admin &middot; {{ $hardwareTechnicianCount ?? 0 }} hardware &middot; {{ $softwareTechnicianCount ?? 0 }} software &middot; {{ $receptionCount ?? 0 }} reception</p>
                    </div>
                </div>
                <a href="{{ route('admin.users.index') }}" class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:hover:bg-neutral-800">Manage users</a>
            </div>
            @endcan

            @if (auth()->user()?->hasPermission(\App\Models\User::PERMISSION_VIEW_QUICK_ORDERS))
            <!-- Quick orders today, with who took each payment -->
            <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="mb-4 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-white">Quick orders today</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">Small on-the-spot jobs, {{ number_format($quickOrdersTodayTotal, 0) }} ETB taken today</p>
                    </div>
                    <a href="{{ route('quick-orders.index') }}" class="shrink-0 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:hover:bg-neutral-800">View all</a>
                </div>
                @forelse ($quickOrdersToday as $quickOrder)
                    <div class="flex items-center justify-between gap-3 border-b border-neutral-100 py-3 last:border-0 dark:border-neutral-800/60">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium text-neutral-900 dark:text-white"><span class="mr-2 inline-flex items-center rounded-lg bg-neutral-100 px-2 py-0.5 text-xs font-semibold text-neutral-600 dark:bg-neutral-800 dark:text-neutral-300">{{ $quickOrder->task_type }}</span>{{ $quickOrder->description }}<span class="ml-2 inline-flex items-center rounded-lg border border-neutral-300 px-2 py-0.5 text-xs font-semibold text-neutral-500 dark:border-neutral-700">{{ $quickOrder->payment_method }}</span></p>
                            <p class="text-xs text-neutral-500 dark:text-neutral-400">{{ $quickOrder->completedByName() }} &middot; {{ $quickOrder->created_at->format('h:i A') }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-semibold tabular-nums text-neutral-900 dark:text-white">{{ number_format($quickOrder->amount, 2) }} ETB</p>
                    </div>
                @empty
                    <p class="py-2 text-sm text-neutral-500 dark:text-neutral-400">No quick orders today yet.</p>
                @endforelse
            </div>
            @endif

            <!-- Tier 3: recent orders table -->
            <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm transition-shadow duration-200 hover:shadow-md dark:border-neutral-800 dark:bg-neutral-900">
                <div class="mb-4 flex items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-semibold tracking-tight text-neutral-900 dark:text-white">Recent orders</h2>
                        <p class="mt-0.5 text-sm text-neutral-500 dark:text-neutral-400">The latest repairs, newest first</p>
                    </div>
                    <a href="{{ route('devices.index') }}" class="shrink-0 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-medium transition hover:bg-neutral-100 focus:outline-none dark:border-neutral-700 dark:hover:bg-neutral-800">View all</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="border-b border-neutral-200 dark:border-neutral-800">
                                <th class="py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Order</th>
                                <th class="py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Client</th>
                                <th class="hidden py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400 sm:table-cell">Device</th>
                                <th class="py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Status</th>
                                <th class="py-3 text-right text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400">Amount</th>
                                <th class="hidden py-3 text-left text-xs font-semibold uppercase tracking-widest text-neutral-500 dark:text-neutral-400 md:table-cell">Received</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentDevices as $device)
                                <tr class="border-b border-neutral-100 transition-colors last:border-0 hover:bg-neutral-50 dark:border-neutral-800/60 dark:hover:bg-neutral-800/50">
                                    <td class="py-4 pr-4"><a href="{{ route('device.show', $device) }}" class="font-medium text-neutral-900 underline decoration-neutral-300 underline-offset-2 dark:text-neutral-100 dark:decoration-neutral-700">{{ $device->order_number }}</a></td>
                                    <td class="py-4 pr-4 text-neutral-900 dark:text-white">{{ $device->client_name }}<br><a href="tel:{{ $device->client_number }}" class="text-xs text-neutral-500 underline underline-offset-2 hover:text-neutral-900 dark:hover:text-white">{{ $device->client_number }}</a></td>
                                    <td class="hidden py-4 pr-4 text-neutral-500 dark:text-neutral-400 sm:table-cell">{{ ucfirst($device->device_type) }} {{ $device->device_model }}</td>
                                    <td class="py-4 pr-4">
                                        @php
                                            $statusColors = [
                                                'pending' => 'bg-yellow-100 dark:bg-yellow-900 text-yellow-800 dark:text-yellow-200',
                                                'in_progress' => 'bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200',
                                                'completed' => 'bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200',
                                                'cancelled' => 'bg-red-100 dark:bg-red-900 text-red-800 dark:text-red-200',
                                                'delivered' => 'bg-teal-100 dark:bg-teal-900 text-teal-800 dark:text-teal-200',
                                            ];
                                        @endphp
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $statusColors[$device->repair_status] ?? 'bg-gray-100 text-gray-800' }}">{{ ucfirst(str_replace('_', ' ', $device->repair_status)) }}</span>
                                    </td>
                                    <td class="py-4 text-right font-medium tabular-nums text-neutral-900 dark:text-white">{{ number_format($device->amount, 2) }} ETB</td>
                                    <td class="hidden py-4 pl-4 text-neutral-500 dark:text-neutral-400 md:table-cell">{{ $device->created_at->format('Y-m-d') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-8 text-center text-neutral-500 dark:text-neutral-400">No orders yet. Add your first order from the Devices page.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
