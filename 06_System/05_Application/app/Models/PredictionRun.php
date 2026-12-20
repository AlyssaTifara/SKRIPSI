<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PredictionRun extends Model
{
    protected $fillable = [
        'planting_cycle_id',
        'model_version_id',
        'created_by',
        'predicted_yield',
        'input_snapshot',
        'predicted_at',
    ];

    protected function casts(): array
    {
        return [
            'predicted_yield' => 'decimal:4',
            'input_snapshot' => 'array',
            'predicted_at' => 'datetime',
        ];
    }

    public function plantingCycle(): BelongsTo
    {
        return $this->belongsTo(PlantingCycle::class);
    }

    public function modelVersion(): BelongsTo
    {
        return $this->belongsTo(ModelVersion::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function productionEstimate(): HasOne
    {
        return $this->hasOne(ProductionEstimate::class);
    }
}