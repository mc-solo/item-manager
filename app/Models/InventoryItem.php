<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class InventoryItem extends Model
{
    /** @use HasFactory<\Database\Factories\InventoryItemFactory> */
    use HasFactory;

    public const STATUS_IN_SHOP = 'in_shop';

    public const STATUS_RETURNED = 'returned';

    public const STATUSES = [self::STATUS_IN_SHOP, self::STATUS_RETURNED];

    /** Accessories that can come in with an item, key => label. */
    public const ACCESSORIES = [
        'charger' => 'Charger',
        'case' => 'Case',
        'sim' => 'SIM',
        'memory_card' => 'Memory card',
    ];

    protected $fillable = [
        'code',
        'item_name',
        'owner_name',
        'owner_phone',
        'photo_path',
        'received_at',
        'notes',
        'storage_location',
        'accessories',
        'status',
        'returned_at',
        'received_by',
        'returned_by',
        'device_id',
    ];

    protected function casts(): array
    {
        return [
            'accessories' => 'array',
            'received_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // INV-0001 style code from the id, so codes never repeat
        // and always sort in received order.
        static::created(function (InventoryItem $item) {
            if (! $item->code) {
                $item->forceFill(['code' => 'INV-' . str_pad((string) $item->id, 4, '0', STR_PAD_LEFT)])->saveQuietly();
            }
        });
    }

    public function device()
    {
        return $this->belongsTo(Device::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function returnedBy()
    {
        return $this->belongsTo(User::class, 'returned_by');
    }

    public function isInShop(): bool
    {
        return $this->status === self::STATUS_IN_SHOP;
    }

    /** Whole days the item has been in the shop, for the over-7-days flag. */
    public function daysInShop(): int
    {
        return (int) $this->received_at->diffInDays(now());
    }

    public function isOverdue(): bool
    {
        return $this->isInShop() && $this->received_at->lt(now()->subDays(7));
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    /** Labels of the accessories recorded with this item. */
    public function accessoryLabels(): array
    {
        return collect($this->accessories ?? [])
            ->map(fn ($key) => self::ACCESSORIES[$key] ?? null)
            ->filter()
            ->values()
            ->all();
    }

    public function scopeInShop($query)
    {
        return $query->where('status', self::STATUS_IN_SHOP);
    }

    public function scopeSearch($query, ?string $search)
    {
        if (! $search) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('code', 'like', "%{$search}%")
                ->orWhere('item_name', 'like', "%{$search}%")
                ->orWhere('owner_name', 'like', "%{$search}%")
                ->orWhere('owner_phone', 'like', "%{$search}%");
        });
    }
}
