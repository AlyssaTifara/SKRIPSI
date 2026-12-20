<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductionEstimate extends Model
{
    protected $fillable = [
        'prediction_run_id',
        'area_m2',
        'estimated_production_kg',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'area_m2' => 'decimal:2',
            'estimated_production_kg' => 'decimal:3',
            'calculated_at' => 'datetime',
        ];
    }

    public function predictionRun(): BelongsTo
    {
        return $this->belongsTo(PredictionRun::class);
    }
}