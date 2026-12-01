<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\QuickOrder;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickOrderController extends Controller
{
    // list quick orders, newest first, for the Flutter app
    public function index(Request $request): JsonResponse
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_VIEW_QUICK_ORDERS)) {
            abort(403, 'You do not have permission to view quick orders.');
        }

        $quickOrders = QuickOrder::with(['user', 'completedBy'])->latest()->paginate(20);

        return response()->json([
            'data' => $quickOrders->getCollection()->map(fn (QuickOrder $quickOrder) => $this->payload($quickOrder))->values()->all(),
            'meta' => [
                'current_page' => $quickOrders->currentPage(),
                'per_page' => $quickOrders->perPage(),
                'total' => $quickOrders->total(),
                'last_page' => $quickOrders->lastPage(),
            ],
        ]);
    }

    // register a quick order from the Flutter app
    public function store(Request $request): JsonResponse
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_CREATE_QUICK_ORDERS)) {
            abort(403, 'You do not have permission to register quick orders.');
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'task_type' => ['required', 'string', 'in:' . implode(',', QuickOrder::TASK_TYPES)],
            'payment_method' => ['required', 'string', 'in:' . implode(',', QuickOrder::PAYMENT_METHODS)],
            'completed_by_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $quickOrder = QuickOrder::create([
            'description' => $validated['description'],
            'task_type' => $validated['task_type'],
            'payment_method' => $validated['payment_method'],
            'amount' => $validated['amount'],
            'user_id' => $request->user()->id,
            'completed_by_id' => $validated['completed_by_id'],
        ]);

        return response()->json(['data' => $this->payload($quickOrder->fresh(['user', 'completedBy']))], 201);
    }

    // delete a quick order; admin only by default (see the permission toggles)
    public function destroy(Request $request, QuickOrder $quickOrder): JsonResponse
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_DELETE_QUICK_ORDERS)) {
            abort(403, 'You do not have permission to delete quick orders.');
        }

        $quickOrder->delete();

        return response()->json(['message' => 'Quick order deleted.']);
    }

    private function payload(QuickOrder $quickOrder): array
    {
        return [
            'id' => $quickOrder->id,
            'description' => $quickOrder->description,
            'task_type' => $quickOrder->task_type,
            'payment_method' => $quickOrder->payment_method,
            'amount' => (float) $quickOrder->amount,
            'recorded_by' => $quickOrder->user?->name,
            'recorded_by_id' => $quickOrder->user_id,
            'completed_by' => $quickOrder->completedByName(),
            'completed_by_id' => $quickOrder->completed_by_id,
            'created_at' => $quickOrder->created_at->toISOString(),
        ];
    }
}
