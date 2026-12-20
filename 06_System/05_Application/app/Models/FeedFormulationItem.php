<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeedFormulationItem extends Model
{
    protected $fillable = [
        'formulation_id',
        'ingredient_name',
        'percentage',
    ];

    protected function casts(): array
    {
        return [
            'percentage' => 'decimal:3',
        ];
    }

    public function formulation(): BelongsTo
    {
        return $this->belongsTo(FeedFormulation::class, 'formulation_id');
    }
}