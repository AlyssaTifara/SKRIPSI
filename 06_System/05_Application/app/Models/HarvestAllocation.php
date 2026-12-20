<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HarvestAllocation extends Model
{
    protected $fillable = [
        'harvest_record_id',
        'allocated_by',
        'feed_kg',
        'other_kg',
        'unallocated_kg',
        'allocated_at',
    ];

    protected function casts(): array
    {
        return [
            'feed_kg' => 'decimal:1',
            'other_kg' => 'decimal:1',
            'unallocated_kg' => 'decimal:1',
            'allocated_at' => 'datetime',
        ];
    }

    public function harvestRecord(): BelongsTo
    {
        return $this->belongsTo(
            ActualHarvestRecord::class,
            'harvest_record_id'
        );
    }

    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }
}