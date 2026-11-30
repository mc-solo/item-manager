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
        'amount',
        'user_id',
    ];

    public const TASK_TYPES = [
        'USB',
        'File transfer',
        'Flashing',
        'Software install',
        'Other',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
