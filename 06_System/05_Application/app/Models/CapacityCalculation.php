<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CapacityCalculation extends Model
{
    protected $fillable = [
        'created_by',
        'available_maize_kg',
        'stock_snapshot',
        'feed_per_bird_g',
        'maize_percentage',
        'period_days',
        'estimated_capacity',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'available_maize_kg' => 'decimal:1',
            'stock_snapshot' => 'array',
            'feed_per_bird_g' => 'decimal:2',
            'maize_percentage' => 'decimal:2',
            'period_days' => 'integer',
            'estimated_capacity' => 'integer',
            'calculated_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}