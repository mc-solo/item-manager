<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InventoryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'item_name' => $this->item_name,
            'owner_name' => $this->owner_name,
            'owner_phone' => $this->owner_phone,
            'photo_url' => $this->photoUrl(),
            'received_at' => $this->received_at?->toISOString(),
            'notes' => $this->notes,
            'storage_location' => $this->storage_location,
            'accessories' => array_values($this->accessories ?? []),
            'accessory_labels' => $this->accessoryLabels(),
            'status' => $this->status,
            'returned_at' => $this->returned_at?->toISOString(),
            'received_by' => $this->whenLoaded('receivedBy', fn () => $this->receivedBy ? [
                'id' => $this->receivedBy->id,
                'name' => $this->receivedBy->name,
            ] : null),
            'returned_by' => $this->whenLoaded('returnedBy', fn () => $this->returnedBy ? [
                'id' => $this->returnedBy->id,
                'name' => $this->returnedBy->name,
            ] : null),
            'device_id' => $this->device_id,
            'device_order_number' => $this->whenLoaded('device', fn () => $this->device?->order_number),
            'days_in_shop' => $this->daysInShop(),
            'is_overdue' => $this->isOverdue(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
