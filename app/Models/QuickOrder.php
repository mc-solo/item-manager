<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QuickOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'description',
        'task_type',
        'payment_method',
        'amount',
        'user_id',
        'completed_by_id',
    ];

    public const TASK_TYPES = [
        'USB',
        'Flashing',
        'Software install',
        'Other',
    ];

    public const PAYMENT_METHODS = [
        'Cash',
        'Telebirr',
        'CBE',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // who did the job; older rows have none, then it falls back to who recorded it
    public function completedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by_id');
    }

    public function completedByName(): string
    {
        return $this->completedBy?->name ?? $this->user?->name ?? 'Unknown';
    }
}
