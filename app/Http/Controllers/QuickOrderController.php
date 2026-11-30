<?php

namespace App\Http\Controllers;

use App\Models\QuickOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuickOrderController extends Controller
{
    // list quick orders, newest first, with today's total
    public function index(): View
    {
        $quickOrders = QuickOrder::with('user')->latest()->paginate(20);
        $todayTotal = QuickOrder::whereDate('created_at', today())->sum('amount');

        return view('quick-orders.index', compact('quickOrders', 'todayTotal'));
    }

    // register a small job that was done on the spot, no full order needed
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'task_type' => ['required', 'string', 'in:' . implode(',', QuickOrder::TASK_TYPES)],
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        QuickOrder::create([
            'description' => $validated['description'],
            'task_type' => $validated['task_type'],
            'amount' => $validated['amount'],
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('quick-orders.index')
            ->with('success', 'Quick order registered.');
    }
}
