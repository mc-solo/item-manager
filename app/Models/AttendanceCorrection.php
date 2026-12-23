<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceCorrection extends Model
{
    protected $fillable = [
        'attendance_record_id',
        'corrected_by',
        'original_clock_in_at',
        'corrected_clock_in_at',
        'original_clock_out_at',
        'corrected_clock_out_at',
        'original_lunch_out_at',
        'corrected_lunch_out_at',
        'original_lunch_in_at',
        'corrected_lunch_in_at',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'original_clock_in_at' => 'datetime',
            'corrected_clock_in_at' => 'datetime',
            'original_clock_out_at' => 'datetime',
            'corrected_clock_out_at' => 'datetime',
            'original_lunch_out_at' => 'datetime',
            'corrected_lunch_out_at' => 'datetime',
            'original_lunch_in_at' => 'datetime',
            'corrected_lunch_in_at' => 'datetime',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
