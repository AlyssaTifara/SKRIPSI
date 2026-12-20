<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ModelVersion extends Model
{
    protected $fillable = [
        'version_name',
        'model_file',
    ];

    public function predictionRuns(): HasMany
    {
        return $this->hasMany(PredictionRun::class);
    }
}