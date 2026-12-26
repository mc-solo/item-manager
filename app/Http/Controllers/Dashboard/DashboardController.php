<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\QuickOrder;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the dashboard view. Every number here comes from the
     * devices, transactions and quick_orders tables, nothing is hardcoded.
     * Quick orders count towards the shop totals too. A technician only
     * sees their own assigned orders, an admin sees the whole shop.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $devices = Device::query()->forUser($user);
        $deviceIds = (clone $devices)->pluck('id');
        $transactions = Transaction::query()->whereIn('device_id', $deviceIds);

        $statusCounts = (clone $devices)->selectRaw('repair_status, count(*) as total')
            ->groupBy('repair_status')
            ->pluck('total', 'repair_status');

        $totalCompletedAmount = (clone $devices)->where('repair_status', 'completed')->sum('amount');

        // Quick orders: an admin sees everyone's, anyone else sees only their own,
        // so the admin always knows who took each quick payment.
        // A quick order is finished on the spot, so it counts as completed
        // work on the day it was done: in the chart, in today's figures,
        // and in the payment totals.
        $quickOrdersScope = QuickOrder::query();
        if (! $user?->hasPermission(User::PERMISSION_MANAGE_USERS)) {
            $quickOrdersScope->where('user_id', $user?->id);
        }
        $quickOrdersTotal = (clone $quickOrdersScope)->sum('amount');
        $quickOrdersCount = (clone $quickOrdersScope)->count();
        $quickOrdersThisMonthTotal = (clone $quickOrdersScope)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount');
        $quickOrdersTodayTotal = (clone $quickOrdersScope)->whereDate('created_at', today())->sum('amount');
        $quickOrdersTodayCount = (clone $quickOrdersScope)->whereDate('created_at', today())->count();

        // Daily report: what money was actually paid on one day, split
        // by how it was paid (Cash, Telebirr, CBE). Repair payments and
        // quick orders both count, on the day the money came in.
        // ?report_date= picks the day, default today; a bad date just
        // falls back to today. A payment with no method recorded is
        // left out of the report.
        $reportDate = today();
        if (is_string($request->query('report_date')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('report_date'))) {
            $reportDate = Carbon::createFromFormat('Y-m-d', $request->query('report_date'))->startOfDay();
        }

        $dailyByMethod = [];
        foreach (QuickOrder::PAYMENT_METHODS as $method) {
            $dailyByMethod[$method] = ['method' => $method, 'jobs' => 0, 'amount' => 0.0];
        }
        $addDailyPayment = function ($method, $jobs, $amount) use (&$dailyByMethod) {
            // Only Cash, Telebirr and CBE show in the report. A payment
            // saved before a method was asked for has no method and is
            // left out of the daily totals.
            if (! in_array($method, QuickOrder::PAYMENT_METHODS, true)) {
                return;
            }
            $dailyByMethod[$method]['jobs'] += (int) $jobs;
            $dailyByMethod[$method]['amount'] += (float) $amount;
        };
        $repairPayments = (clone $transactions)->whereDate('created_at', $reportDate)
            ->selectRaw('payment_method, count(*) as jobs, sum(amount) as amount')
            ->groupBy('payment_method')->get();
        foreach ($repairPayments as $row) {
            $addDailyPayment($row->payment_method, $row->jobs, $row->amount);
        }
        $quickPayments = (clone $quickOrdersScope)->whereDate('created_at', $reportDate)
            ->selectRaw('payment_method, count(*) as jobs, sum(amount) as amount')
            ->groupBy('payment_method')->get();
        foreach ($quickPayments as $row) {
            $addDailyPayment($row->payment_method, $row->jobs, $row->amount);
        }
        $dailyPaymentsByMethod = array_values($dailyByMethod);
        $dailyPaymentsTotal = array_sum(array_column($dailyByMethod, 'amount'));
        $dailyPaymentsCount = array_sum(array_column($dailyByMethod, 'jobs'));
        $dailyReceived = (clone $devices)->whereDate('created_at', $reportDate)->count();
        $dailyCompleted = (clone $devices)->where('repair_status', 'completed')->whereDate('updated_at', $reportDate)->count()
            + (clone $quickOrdersScope)->whereDate('created_at', $reportDate)->count();
        $dailyCompletedAmount = (clone $devices)->where('repair_status', 'completed')->whereDate('updated_at', $reportDate)->sum('amount')
            + (clone $quickOrdersScope)->whereDate('created_at', $reportDate)->sum('amount');

        // Completed amount per day for this week, Monday to today, for
        // the chart: completed repairs plus quick orders done that day.
        $weekStart = now()->startOfWeek();
        $weekDays = collect(range(0, $weekStart->diffInDays(today())))->map(function ($offset) use ($weekStart, $devices, $quickOrdersScope) {
            $date = $weekStart->copy()->addDays($offset);

            return [
                'label' => $date->format('D'),
                'amount' => (float) ((clone $devices)->where('repair_status', 'completed')
                    ->whereDate('updated_at', $date)
                    ->sum('amount') + (clone $quickOrdersScope)->whereDate('created_at', $date)->sum('amount')),
            ];
        });
        $weekMax = max(1, $weekDays->max('amount'));

        $data = [
            'totalDevices' => (clone $devices)->count() + $quickOrdersCount,
            'statusCounts' => $statusCounts,
            'pendingCount' => (int) ($statusCounts['pending'] ?? 0),
            'inProgressCount' => (int) ($statusCounts['in_progress'] ?? 0),
            'completedCount' => (int) ($statusCounts['completed'] ?? 0),
            'deliveredCount' => (int) ($statusCounts['delivered'] ?? 0),
            'cancelledCount' => (int) ($statusCounts['cancelled'] ?? 0),
            'totalCompletedAmount' => $totalCompletedAmount + $quickOrdersTotal,
            'quickOrdersTotal' => $quickOrdersTotal,
            'quickOrdersCount' => $quickOrdersCount,
            'totalAmount' => (clone $devices)->sum('amount'),
            'reportDate' => $reportDate,
            'dailyPaymentsByMethod' => $dailyPaymentsByMethod,
            'dailyPaymentsTotal' => $dailyPaymentsTotal,
            'dailyPaymentsCount' => $dailyPaymentsCount,
            'dailyReceived' => $dailyReceived,
            'dailyCompleted' => $dailyCompleted,
            'dailyCompletedAmount' => $dailyCompletedAmount,
            'completedThisMonthAmount' => (clone $devices)->where('repair_status', 'completed')->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount') + $quickOrdersThisMonthTotal,
            'weekDays' => $weekDays,
            'weekMax' => $weekMax,
            'amountByType' => (clone $devices)->selectRaw('device_type, count(*) as total, sum(amount) as amount')->groupBy('device_type')->orderByDesc('amount')->get(),
            'recentDevices' => (clone $devices)->latest('created_at')->latest('id')->limit(10)->get(),
            'needsAttention' => (clone $devices)->whereIn('repair_status', ['pending', 'in_progress'])->oldest('created_at')->limit(5)->get(),
        ];

        $data['quickOrdersToday'] = (clone $quickOrdersScope)->with(['user', 'completedBy'])->whereDate('created_at', today())->latest('created_at')->latest('id')->limit(10)->get();
        $data['quickOrdersTodayTotal'] = $quickOrdersTodayTotal;
        $data['quickOrdersThisMonthTotal'] = $quickOrdersThisMonthTotal;

        // Weekly report, admin only: who completed what money this week,
        // so the admin can work out commission per person. Completed
        // repairs count for the assigned technician, on the day the
        // repair was marked completed (updated_at, same as the rest of
        // the dashboard). Quick orders count for who did them
        // (completed_by_id, falling back to who recorded it), on the
        // day they were done. Week is Monday to Sunday.
        if ($user?->hasPermission(User::PERMISSION_MANAGE_USERS)) {
            $weekEnd = now()->endOfWeek();

            $repairRows = Device::query()
                ->where('repair_status', 'completed')
                ->whereBetween('updated_at', [$weekStart, $weekEnd])
                ->selectRaw('assigned_to, count(*) as jobs, sum(amount) as amount')
                ->groupBy('assigned_to')
                ->get();

            $quickRows = QuickOrder::query()
                ->whereBetween('created_at', [$weekStart, $weekEnd])
                ->selectRaw('coalesce(completed_by_id, user_id) as person_id, count(*) as jobs, sum(amount) as amount')
                ->groupBy('person_id')
                ->get();

            $personIds = $repairRows->pluck('assigned_to')
                ->merge($quickRows->pluck('person_id'))
                ->filter()->unique()->values();
            $people = User::query()->whereIn('id', $personIds)->get()->keyBy('id');

            $weeklyByPerson = [];
            foreach ($repairRows as $row) {
                $person = $row->assigned_to ? $people->get($row->assigned_to) : null;
                $key = $row->assigned_to ?? 'unassigned';
                $weeklyByPerson[$key] = [
                    'name' => $person?->name ?? 'Unassigned',
                    'role' => $person ? User::roleLabel($person->role) : null,
                    'repair_jobs' => (int) $row->jobs,
                    'repair_amount' => (float) $row->amount,
                    'quick_jobs' => 0,
                    'quick_amount' => 0.0,
                ];
            }
            foreach ($quickRows as $row) {
                $person = $row->person_id ? $people->get($row->person_id) : null;
                $key = $row->person_id ?? 'unassigned';
                if (! isset($weeklyByPerson[$key])) {
                    $weeklyByPerson[$key] = [
                        'name' => $person?->name ?? 'Unassigned',
                        'role' => $person ? User::roleLabel($person->role) : null,
                        'repair_jobs' => 0,
                        'repair_amount' => 0.0,
                        'quick_jobs' => 0,
                        'quick_amount' => 0.0,
                    ];
                }
                $weeklyByPerson[$key]['quick_jobs'] = (int) $row->jobs;
                $weeklyByPerson[$key]['quick_amount'] = (float) $row->amount;
            }

            $weeklyReport = collect($weeklyByPerson)->map(function ($row) {
                $row['total_amount'] = $row['repair_amount'] + $row['quick_amount'];
                $row['total_jobs'] = $row['repair_jobs'] + $row['quick_jobs'];

                return $row;
            })->sortByDesc('total_amount')->values();

            $data['weeklyReport'] = $weeklyReport;
            $data['weeklyReportStart'] = $weekStart;
            $data['weeklyReportEnd'] = $weekEnd;
            $data['weeklyReportTotals'] = [
                'repair_jobs' => $weeklyReport->sum('repair_jobs'),
                'repair_amount' => $weeklyReport->sum('repair_amount'),
                'quick_jobs' => $weeklyReport->sum('quick_jobs'),
                'quick_amount' => $weeklyReport->sum('quick_amount'),
                'total_amount' => $weeklyReport->sum('total_amount'),
            ];
        }

        // Manage-users only: who can use the shop.
        if ($user?->hasPermission(User::PERMISSION_MANAGE_USERS)) {
            $data['totalUsers'] = User::count();
            $data['adminCount'] = User::where('role', User::ROLE_ADMIN)->count();
            $data['hardwareTechnicianCount'] = User::where('role', User::ROLE_HARDWARE_TECHNICIAN)->count();
            $data['softwareTechnicianCount'] = User::where('role', User::ROLE_SOFTWARE_TECHNICIAN)->count();
            $data['receptionCount'] = User::where('role', User::ROLE_RECEPTION)->count();
        }

        // Inventory custody log: what is physically in the shop now,
        // what arrived today, and what has waited over 7 days.
        if ($user?->hasPermission(User::PERMISSION_VIEW_INVENTORY)) {
            $data['inventoryInShopCount'] = InventoryItem::inShop()->count();
            $data['inventoryReceivedTodayCount'] = InventoryItem::whereDate('received_at', today())->count();
            $data['inventoryOverdueCount'] = InventoryItem::inShop()
                ->where('received_at', '<', now()->subDays(7))->count();
        }

        return view('dashboard', $data);
    }
}
