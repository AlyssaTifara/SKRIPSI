<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeedFormulation extends Model
{
    protected $fillable = [
        'formulation_name',
        'source_name',
        'source_year',
        'version',
    ];

    protected function casts(): array
    {
        return [
            'source_year' => 'integer',
            'version' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FeedFormulationItem::class, 'formulation_id');
    }

    public function calculations(): HasMany
    {
        return $this->hasMany(FormulationCalculation::class, 'formulation_id');
    }
}