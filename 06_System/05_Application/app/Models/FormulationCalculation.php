<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormulationCalculation extends Model
{
    protected $fillable = [
        'formulation_id',
        'created_by',
        'maize_weight_kg',
        'total_feed_kg',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'maize_weight_kg' => 'decimal:3',
            'total_feed_kg' => 'decimal:3',
            'calculated_at' => 'datetime',
        ];
    }

    public function formulation(): BelongsTo
    {
        return $this->belongsTo(FeedFormulation::class, 'formulation_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(
            FormulationCalculationItem::class,
            'calculation_id'
        );
    }
}