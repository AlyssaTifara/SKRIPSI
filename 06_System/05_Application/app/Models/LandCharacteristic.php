<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LandCharacteristic extends Model
{
    protected $fillable = [
        'plot_id',
        'elevation',
        'slope',
        'clay',
        'cec',
        'som',
        'ph',
    ];

    protected function casts(): array
    {
        return [
            'elevation' => 'decimal:2',
            'slope' => 'decimal:4',
            'clay' => 'decimal:4',
            'cec' => 'decimal:4',
            'som' => 'decimal:4',
            'ph' => 'decimal:2',
        ];
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }
}