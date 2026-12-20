<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PopulationUpdate extends Model
{
    protected $fillable = [
        'recorded_by',
        'population',
        'effective_at',
    ];

    protected function casts(): array
    {
        return [
            'population' => 'integer',
            'effective_at' => 'datetime',
        ];
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function feedCalculations(): HasMany
    {
        return $this->hasMany(FeedCalculation::class);
    }
}