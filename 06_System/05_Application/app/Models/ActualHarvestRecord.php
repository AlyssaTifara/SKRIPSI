<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ActualHarvestRecord extends Model
{
    protected $fillable = [
        'planting_cycle_id',
        'recorded_by',
        'harvest_date',
        'harvest_weight_kg',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'harvest_date' => 'date',
            'harvest_weight_kg' => 'decimal:1',
        ];
    }

    public function plantingCycle(): BelongsTo
    {
        return $this->belongsTo(PlantingCycle::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function allocation(): HasOne
    {
        return $this->hasOne(HarvestAllocation::class, 'harvest_record_id');
    }
}