<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DeviceResource;
use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\QuickOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Same queries as the web DashboardController, returned as JSON.
     * Every number comes from the devices, transactions and quick_orders
     * tables, nothing is hardcoded. Quick orders count towards the shop
     * totals too. A technician only sees their own assigned orders, an
     * admin sees the whole shop.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $devices = Device::query()->forUser($user);
        $deviceIds = (clone $devices)->pluck('id');
        $transactions = Transaction::query()->whereIn('device_id', $deviceIds);

        $statusCounts = (clone $devices)->selectRaw('repair_status, count(*) as total')
            ->groupBy('repair_status')
            ->pluck('total', 'repair_status');

        $totalCompletedAmount = (clone $devices)->where('repair_status', 'completed')->sum('amount');

        // Quick orders: an admin sees everyone's, anyone else sees only their own.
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
            'statusCounts' => $statusCounts->all(),
            'pendingCount' => (int) ($statusCounts['pending'] ?? 0),
            'inProgressCount' => (int) ($statusCounts['in_progress'] ?? 0),
            'completedCount' => (int) ($statusCounts['completed'] ?? 0),
            'deliveredCount' => (int) ($statusCounts['delivered'] ?? 0),
            'cancelledCount' => (int) ($statusCounts['cancelled'] ?? 0),
            'totalCompletedAmount' => (float) ($totalCompletedAmount + $quickOrdersTotal),
            'quickOrdersTotal' => (float) $quickOrdersTotal,
            'quickOrdersCount' => $quickOrdersCount,
            'quickOrdersTodayTotal' => (float) $quickOrdersTodayTotal,
            'quickOrdersThisMonthTotal' => (float) $quickOrdersThisMonthTotal,
            'quickOrdersToday' => (clone $quickOrdersScope)->with(['user', 'completedBy'])->whereDate('created_at', today())->latest('created_at')->latest('id')->limit(10)->get()
                ->map(fn (QuickOrder $quickOrder) => [
                    'id' => $quickOrder->id,
                    'description' => $quickOrder->description,
                    'task_type' => $quickOrder->task_type,
                    'payment_method' => $quickOrder->payment_method,
                    'amount' => (float) $quickOrder->amount,
                    'recorded_by' => $quickOrder->user->name ?? null,
                    'completed_by' => $quickOrder->completedByName(),
                    'created_at' => $quickOrder->created_at->toISOString(),
                ])
                ->values()
                ->all(),
            'totalAmount' => (float) (clone $devices)->sum('amount'),
            'todayReceived' => (clone $devices)->whereDate('created_at', today())->count(),
            'todayCompleted' => (clone $devices)->where('repair_status', 'completed')->whereDate('updated_at', today())->count() + $quickOrdersTodayCount,
            'todayCompletedAmount' => (float) ((clone $devices)->where('repair_status', 'completed')->whereDate('updated_at', today())->sum('amount') + $quickOrdersTodayTotal),
            'receivedThisWeek' => (clone $devices)->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'completedThisMonthAmount' => (float) ((clone $devices)->where('repair_status', 'completed')->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount') + $quickOrdersThisMonthTotal),
            'transactionCount' => (clone $transactions)->count() + $quickOrdersCount,
            'transactionTotal' => (float) ((clone $transactions)->sum('amount') + $quickOrdersTotal),
            'depositTotal' => (float) (clone $transactions)->where('type', 'deposit')->sum('amount'),
            'cashTotal' => (float) (clone $transactions)->where('type', 'cash')->sum('amount'),
            'weekDays' => $weekDays->values()->all(),
            'weekMax' => (float) $weekMax,
            'amountByType' => (clone $devices)->selectRaw('device_type, count(*) as total, sum(amount) as amount')
                ->groupBy('device_type')
                ->orderByDesc('amount')
                ->get()
                ->map(fn ($row) => [
                    'device_type' => $row->device_type,
                    'total' => (int) $row->total,
                    'amount' => (float) $row->amount,
                ])
                ->values()
                ->all(),
            'recentDevices' => (clone $devices)->latest('created_at')->latest('id')->limit(10)->get()
                ->map(fn (Device $device) => (new DeviceResource($device))->toArray($request))
                ->values()
                ->all(),
            'needsAttention' => (clone $devices)->whereIn('repair_status', ['pending', 'in_progress'])->oldest('created_at')->limit(5)->get()
                ->map(fn (Device $device) => (new DeviceResource($device))->toArray($request))
                ->values()
                ->all(),
        ];

        // Inventory custody log counts, additive only. Same gate as the
        // web dashboard card: view_inventory holders see them.
        if ($user?->hasPermission(User::PERMISSION_VIEW_INVENTORY)) {
            $data['inventory'] = [
                'in_shop_now' => InventoryItem::inShop()->count(),
                'received_today' => InventoryItem::whereDate('received_at', today())->count(),
                'over_7_days' => InventoryItem::inShop()
                    ->where('received_at', '<', now()->subDays(7))->count(),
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

        return response()->json($data);
    }
}
