<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryController extends Controller
{
    // Custody log list. In shop by default, oldest first, so the
    // longest-waiting items surface instead of being forgotten.
    public function index(Request $request): View
    {
        $this->authorizeView($request);

        $status = $request->query('status', InventoryItem::STATUS_IN_SHOP);
        if (! in_array($status, [...InventoryItem::STATUSES, 'all'], true)) {
            $status = InventoryItem::STATUS_IN_SHOP;
        }
        $search = trim((string) $request->query('q', ''));
        $overdueOnly = $request->boolean('overdue');

        $items = InventoryItem::query()
            ->with(['device', 'receivedBy', 'returnedBy'])
            ->search($search)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($overdueOnly, fn ($q) => $q->inShop()->where('received_at', '<', now()->subDays(7)))
            ->when(
                $status === InventoryItem::STATUS_RETURNED,
                fn ($q) => $q->orderByDesc('returned_at'),
                fn ($q) => $q->orderBy('received_at')
            )
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'in_shop' => InventoryItem::inShop()->count(),
            'returned' => InventoryItem::where('status', InventoryItem::STATUS_RETURNED)->count(),
            'all' => InventoryItem::count(),
            'overdue' => InventoryItem::inShop()->where('received_at', '<', now()->subDays(7))->count(),
        ];

        return view('inventory.index', compact('items', 'status', 'search', 'overdueOnly', 'counts'));
    }

    public function create(Request $request): View
    {
        $this->authorizeManage($request);

        return view('inventory.create', ['item' => new InventoryItem(['received_at' => now()])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeManage($request);

        $data = $this->validated($request);
        $data['received_by'] = $request->user()->id;
        $data['status'] = InventoryItem::STATUS_IN_SHOP;

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('inventory', 'public');
        }

        $item = InventoryItem::create($data);

        return redirect()->route('inventory.index')
            ->with('success', "{$item->code} received and added to inventory.");
    }

    public function edit(Request $request, InventoryItem $inventoryItem): View
    {
        $this->authorizeManage($request);

        return view('inventory.edit', ['item' => $inventoryItem->load('device')]);
    }

    public function update(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        $this->authorizeManage($request);

        $data = $this->validated($request);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('inventory', 'public');
            if ($inventoryItem->photo_path) {
                Storage::disk('public')->delete($inventoryItem->photo_path);
            }
        }

        $inventoryItem->update($data);

        return redirect()->route('inventory.index', ['status' => $inventoryItem->status])
            ->with('success', "{$inventoryItem->code} updated.");
    }

    // Hand the item back to its owner, recording who and when.
    public function markReturned(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        $this->authorizeManage($request);

        if ($inventoryItem->isInShop()) {
            $inventoryItem->update([
                'status' => InventoryItem::STATUS_RETURNED,
                'returned_at' => now(),
                'returned_by' => $request->user()->id,
            ]);
        }

        return redirect()->back()
            ->with('success', "{$inventoryItem->code} marked as returned.");
    }

    // Undo a return marked by mistake.
    public function reopen(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        $this->authorizeManage($request);

        if (! $inventoryItem->isInShop()) {
            $inventoryItem->update([
                'status' => InventoryItem::STATUS_IN_SHOP,
                'returned_at' => null,
                'returned_by' => null,
            ]);
        }

        return redirect()->back()
            ->with('success', "{$inventoryItem->code} is back in shop.");
    }

    // Admin only, enforced here, not just by hiding the button.
    public function destroy(Request $request, InventoryItem $inventoryItem): RedirectResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Only an admin can delete inventory items.');
        }

        if ($inventoryItem->photo_path) {
            Storage::disk('public')->delete($inventoryItem->photo_path);
        }
        $code = $inventoryItem->code;
        $inventoryItem->delete();

        return redirect()->route('inventory.index')
            ->with('success', "{$code} deleted.");
    }

    private function authorizeView(Request $request): void
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_VIEW_INVENTORY)) {
            abort(403, 'You do not have permission to view inventory.');
        }
    }

    private function authorizeManage(Request $request): void
    {
        if (! $request->user()?->hasPermission(User::PERMISSION_MANAGE_INVENTORY)) {
            abort(403, 'You do not have permission to manage inventory.');
        }
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'item_name' => ['required', 'string', 'max:255'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_phone' => ['nullable', 'string', 'max:30'],
            // Photos are compressed in the browser before upload, so
            // they arrive small; the cap is a safety net.
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'received_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'storage_location' => ['nullable', 'string', 'max:255'],
            'accessories' => ['nullable', 'array'],
            'accessories.*' => [Rule::in(array_keys(InventoryItem::ACCESSORIES))],
            'device_order_number' => ['nullable', 'string', 'max:255', Rule::exists('devices', 'order_number')],
        ], [
            'device_order_number.exists' => 'No repair order with that order number was found.',
        ]);

        $deviceId = null;
        if (! empty($validated['device_order_number'])) {
            $deviceId = Device::where('order_number', trim($validated['device_order_number']))->value('id');
        }
        unset($validated['photo'], $validated['device_order_number']);

        return array_merge($validated, [
            'received_at' => $validated['received_at'] ?? now(),
            'accessories' => array_values($validated['accessories'] ?? []),
            'device_id' => $deviceId,
        ]);
    }
}
