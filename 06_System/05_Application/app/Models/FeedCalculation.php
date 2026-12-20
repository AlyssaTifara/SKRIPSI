<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedCalculation extends Model
{
    protected $fillable = [
        'population_update_id',
        'created_by',
        'population_snapshot',
        'feed_per_bird_g',
        'maize_percentage',
        'period_days',
        'total_feed_kg',
        'maize_requirement_kg',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'population_snapshot' => 'integer',
            'feed_per_bird_g' => 'decimal:2',
            'maize_percentage' => 'decimal:2',
            'period_days' => 'integer',
            'total_feed_kg' => 'decimal:3',
            'maize_requirement_kg' => 'decimal:3',
            'calculated_at' => 'datetime',
        ];
    }

    public function populationUpdate(): BelongsTo
    {
        return $this->belongsTo(PopulationUpdate::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}