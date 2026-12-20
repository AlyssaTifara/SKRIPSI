<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plot extends Model
{
    protected $fillable = [
        'plot_code',
        'length_m',
        'width_m',
        'area_m2',
    ];

    protected function casts(): array
    {
        return [
            'length_m' => 'decimal:2',
            'width_m' => 'decimal:2',
            'area_m2' => 'decimal:2',
        ];
    }

    public function landCharacteristic(): HasOne
    {
        return $this->hasOne(LandCharacteristic::class);
    }

    public function plantingCycles(): HasMany
    {
        return $this->hasMany(PlantingCycle::class);
    }
}