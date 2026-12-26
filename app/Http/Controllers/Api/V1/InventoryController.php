<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\InventoryItemResource;
use App\Models\Device;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class InventoryController extends Controller
{
    /**
     * Custody log list. Same defaults as the web list: in shop by
     * default, oldest first, so the longest-waiting items surface.
     * Returned items sort by returned time, newest first.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorizeView($request);

        $filters = $request->validate([
            'status' => ['nullable', 'string', Rule::in([...InventoryItem::STATUSES, 'all'])],
            'search' => ['nullable', 'string', 'max:255'],
            'over_7_days' => ['nullable', Rule::in([true, false, 1, 0, '1', '0', 'true', 'false'])],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $status = $filters['status'] ?? InventoryItem::STATUS_IN_SHOP;
        $overdueOnly = $request->boolean('over_7_days');
        $perPage = max(1, min((int) ($filters['per_page'] ?? 20), 100));

        $items = InventoryItem::query()
            ->with(['device', 'receivedBy', 'returnedBy'])
            ->search(trim((string) ($filters['search'] ?? '')))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($overdueOnly, fn ($q) => $q->inShop()->where('received_at', '<', now()->subDays(7)))
            ->when(
                $status === InventoryItem::STATUS_RETURNED,
                fn ($q) => $q->orderByDesc('returned_at')->orderByDesc('id'),
                fn ($q) => $q->orderBy('received_at')->orderBy('id')
            )
            ->paginate($perPage)
            ->withQueryString();

        return InventoryItemResource::collection($items);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeManage($request);

        $data = $this->validated($request);
        $data['received_by'] = $request->user()->id;
        $data['status'] = InventoryItem::STATUS_IN_SHOP;

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('inventory', 'public');
        }

        $item = InventoryItem::create($data);
        $item->load(['device', 'receivedBy', 'returnedBy']);

        return (new InventoryItemResource($item))->response()->setStatusCode(201);
    }

    public function show(Request $request, InventoryItem $inventoryItem): JsonResponse
    {
        $this->authorizeView($request);

        $inventoryItem->load(['device', 'receivedBy', 'returnedBy']);

        return (new InventoryItemResource($inventoryItem))->response();
    }

    /**
     * PUT is a full update with the same required fields as create.
     * PATCH is partial: fields left out keep their current values,
     * a nullable field sent as null clears it. Replacing the photo
     * deletes the old file, same as the web.
     */
    public function update(Request $request, InventoryItem $inventoryItem): JsonResponse
    {
        $this->authorizeManage($request);

        $data = $this->validated($request, partial: $request->isMethod('patch'), item: $inventoryItem);

        if ($request->hasFile('photo')) {
            $data['photo_path'] = $request->file('photo')->store('inventory', 'public');
            if ($inventoryItem->photo_path) {
                Storage::disk('public')->delete($inventoryItem->photo_path);
            }
        }

        $inventoryItem->update($data);
        $inventoryItem->load(['device', 'receivedBy', 'returnedBy']);

        return (new InventoryItemResource($inventoryItem))->response();
    }

    // Hand the item back to its owner, recording who and when.
    public function markReturned(Request $request, InventoryItem $inventoryItem): JsonResponse
    {
        $this->authorizeManage($request);

        if ($inventoryItem->isInShop()) {
            $inventoryItem->update([
                'status' => InventoryItem::STATUS_RETURNED,
                'returned_at' => now(),
                'returned_by' => $request->user()->id,
            ]);
        }

        $inventoryItem->load(['device', 'receivedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Inventory item marked as returned.',
            'data' => (new InventoryItemResource($inventoryItem))->toArray($request),
        ]);
    }

    // Undo a return marked by mistake.
    public function reopen(Request $request, InventoryItem $inventoryItem): JsonResponse
    {
        $this->authorizeManage($request);

        if (! $inventoryItem->isInShop()) {
            $inventoryItem->update([
                'status' => InventoryItem::STATUS_IN_SHOP,
                'returned_at' => null,
                'returned_by' => null,
            ]);
        }

        $inventoryItem->load(['device', 'receivedBy', 'returnedBy']);

        return response()->json([
            'message' => 'Inventory item is back in shop.',
            'data' => (new InventoryItemResource($inventoryItem))->toArray($request),
        ]);
    }

    // Admin only, enforced here, not just by hiding the button.
    public function destroy(Request $request, InventoryItem $inventoryItem): JsonResponse
    {
        if (! $request->user()?->isAdmin()) {
            abort(403, 'Only an admin can delete inventory items.');
        }

        if ($inventoryItem->photo_path) {
            Storage::disk('public')->delete($inventoryItem->photo_path);
        }
        $inventoryItem->delete();

        return response()->json(['message' => 'Inventory item deleted.']);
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

    /**
     * Same field rules as the web form. The client compresses the
     * photo before upload (max 1600px WebP quality 0.82); the server
     * only validates the type and size cap and stores the file.
     */
    private function validated(Request $request, bool $partial = false, ?InventoryItem $item = null): array
    {
        $sometimes = $partial ? ['sometimes'] : [];

        $validated = $request->validate([
            'item_name' => [...$sometimes, 'required', 'string', 'max:255'],
            'owner_name' => [...$sometimes, 'required', 'string', 'max:255'],
            'owner_phone' => [...$sometimes, 'nullable', 'string', 'max:30'],
            'photo' => [...$sometimes, 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'received_at' => [...$sometimes, 'nullable', 'date'],
            'notes' => [...$sometimes, 'nullable', 'string', 'max:2000'],
            'storage_location' => [...$sometimes, 'nullable', 'string', 'max:255'],
            'accessories' => [...$sometimes, 'nullable', 'array'],
            'accessories.*' => [Rule::in(array_keys(InventoryItem::ACCESSORIES))],
            'device_order_number' => [...$sometimes, 'nullable', 'string', 'max:255', Rule::exists('devices', 'order_number')],
        ], [
            'device_order_number.exists' => 'No repair order with that order number was found.',
        ]);

        unset($validated['photo']);

        // Repair order link: left out on a partial update keeps the
        // current link, sent empty unlinks, sent with an order number
        // links to that order.
        if (array_key_exists('device_order_number', $validated)) {
            $orderNumber = trim((string) $validated['device_order_number']);
            $validated['device_id'] = $orderNumber !== ''
                ? Device::where('order_number', $orderNumber)->value('id')
                : null;
            unset($validated['device_order_number']);
        } elseif (! $partial) {
            $validated['device_id'] = null;
        }

        if (array_key_exists('accessories', $validated)) {
            $validated['accessories'] = array_values($validated['accessories'] ?? []);
        } elseif (! $partial) {
            $validated['accessories'] = [];
        }

        if (! $partial && empty($validated['received_at'])) {
            $validated['received_at'] = $item?->received_at ?? now();
        } elseif ($partial && array_key_exists('received_at', $validated) && empty($validated['received_at'])) {
            unset($validated['received_at']);
        }

        return $validated;
    }
}
