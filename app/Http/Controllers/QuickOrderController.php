<?php

namespace App\Http\Controllers;

use App\Models\QuickOrder;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class QuickOrderController extends Controller
{
    // list quick orders, newest first, with today's total
    public function index(Request $request): View
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_VIEW_QUICK_ORDERS)) {
            abort(403, 'You do not have permission to view quick orders.');
        }

        $quickOrders = QuickOrder::with(['user', 'completedBy'])->latest()->paginate(20);
        $todayTotal = QuickOrder::whereDate('created_at', today())->sum('amount');
        // Only technicians do the work, so only they can be picked as
        // who completed it. Admins and reception are left out.
        $users = User::whereIn('role', User::TECHNICIAN_ROLES)->orderBy('name')->get();

        return view('quick-orders.index', compact('quickOrders', 'todayTotal', 'users'));
    }

    // register a small job that was done on the spot, no full order needed
    public function store(Request $request): RedirectResponse
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_CREATE_QUICK_ORDERS)) {
            abort(403, 'You do not have permission to register quick orders.');
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'task_type' => ['required', 'string', 'in:' . implode(',', QuickOrder::TASK_TYPES)],
            'payment_method' => ['required', 'string', 'in:' . implode(',', QuickOrder::PAYMENT_METHODS)],
            'completed_by_id' => ['required', 'integer', Rule::exists('users', 'id')->whereIn('role', User::TECHNICIAN_ROLES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        QuickOrder::create([
            'description' => $validated['description'],
            'task_type' => $validated['task_type'],
            'payment_method' => $validated['payment_method'],
            'amount' => $validated['amount'],
            'user_id' => $request->user()->id,
            'completed_by_id' => $validated['completed_by_id'],
        ]);

        return redirect()->route('quick-orders.index')
            ->with('success', 'Quick order registered.');
    }

    // delete a quick order; admin only by default (see the permission toggles)
    public function destroy(Request $request, QuickOrder $quickOrder): RedirectResponse
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_DELETE_QUICK_ORDERS)) {
            abort(403, 'You do not have permission to delete quick orders.');
        }

        $quickOrder->delete();

        return redirect()->route('quick-orders.index')
            ->with('success', 'Quick order deleted.');
    }
}
