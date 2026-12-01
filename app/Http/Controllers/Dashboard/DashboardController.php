<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\QuickOrder;
use App\Models\Transaction;
use App\Models\User;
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

        // Completed amount per day for the last 7 days, for the chart:
        // completed repairs plus quick orders done that day.
        $weekDays = collect(range(6, 0))->map(function ($daysAgo) use ($devices, $quickOrdersScope) {
            $date = today()->subDays($daysAgo);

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
            'todayReceived' => (clone $devices)->whereDate('created_at', today())->count(),
            'todayCompleted' => (clone $devices)->where('repair_status', 'completed')->whereDate('updated_at', today())->count() + $quickOrdersTodayCount,
            'todayCompletedAmount' => (clone $devices)->where('repair_status', 'completed')->whereDate('updated_at', today())->sum('amount') + $quickOrdersTodayTotal,
            'receivedThisWeek' => (clone $devices)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'completedThisMonthAmount' => (clone $devices)->where('repair_status', 'completed')->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount') + $quickOrdersThisMonthTotal,
            'transactionCount' => (clone $transactions)->count() + $quickOrdersCount,
            'transactionTotal' => (clone $transactions)->sum('amount') + $quickOrdersTotal,
            'depositTotal' => (clone $transactions)->where('type', 'deposit')->sum('amount'),
            'cashTotal' => (clone $transactions)->where('type', 'cash')->sum('amount'),
            'weekDays' => $weekDays,
            'weekMax' => $weekMax,
            'amountByType' => (clone $devices)->selectRaw('device_type, count(*) as total, sum(amount) as amount')->groupBy('device_type')->orderByDesc('amount')->get(),
            'recentDevices' => (clone $devices)->latest('created_at')->latest('id')->limit(10)->get(),
            'needsAttention' => (clone $devices)->whereIn('repair_status', ['pending', 'in_progress'])->oldest('created_at')->limit(5)->get(),
        ];

        $data['quickOrdersToday'] = (clone $quickOrdersScope)->with(['user', 'completedBy'])->whereDate('created_at', today())->latest('created_at')->latest('id')->limit(10)->get();
        $data['quickOrdersTodayTotal'] = $quickOrdersTodayTotal;
        $data['quickOrdersThisMonthTotal'] = $quickOrdersThisMonthTotal;

        // Manage-users only: who can use the shop.
        if ($user?->hasPermission(User::PERMISSION_MANAGE_USERS)) {
            $data['totalUsers'] = User::count();
            $data['adminCount'] = User::where('role', User::ROLE_ADMIN)->count();
            $data['hardwareTechnicianCount'] = User::where('role', User::ROLE_HARDWARE_TECHNICIAN)->count();
            $data['softwareTechnicianCount'] = User::where('role', User::ROLE_SOFTWARE_TECHNICIAN)->count();
            $data['receptionCount'] = User::where('role', User::ROLE_RECEPTION)->count();
        }

        return view('dashboard', $data);
    }
}
