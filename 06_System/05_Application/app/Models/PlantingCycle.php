<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlantingCycle extends Model
{
    protected $fillable = [
        'plot_id',
        'created_by',
        'cycle_number',
        'planted_at',
        'expected_harvest_at',
        'harvested_at',
        'cultivation_system',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'cycle_number' => 'integer',
            'planted_at' => 'date',
            'expected_harvest_at' => 'date',
            'harvested_at' => 'date',
        ];
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function predictionRuns(): HasMany
    {
        return $this->hasMany(PredictionRun::class);
    }

    public function actualHarvestRecords(): HasMany
    {
        return $this->hasMany(ActualHarvestRecord::class);
    }
}