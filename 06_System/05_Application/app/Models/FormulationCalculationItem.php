<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormulationCalculationItem extends Model
{
    protected $fillable = [
        'calculation_id',
        'ingredient_name',
        'percentage',
        'weight_kg',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:3',
            'weight_kg' => 'decimal:3',
        ];
    }

    public function calculation(): BelongsTo
    {
        return $this->belongsTo(
            FormulationCalculation::class,
            'calculation_id'
        );
    }
}