<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function plantingCycles(): HasMany
    {
        return $this->hasMany(PlantingCycle::class, 'created_by');
    }

    public function predictionRuns(): HasMany
    {
        return $this->hasMany(PredictionRun::class, 'created_by');
    }

    public function actualHarvestRecords(): HasMany
    {
        return $this->hasMany(ActualHarvestRecord::class, 'recorded_by');
    }

    public function harvestAllocations(): HasMany
    {
        return $this->hasMany(HarvestAllocation::class, 'allocated_by');
    }

    public function populationUpdates(): HasMany
    {
        return $this->hasMany(PopulationUpdate::class, 'recorded_by');
    }

    public function feedCalculations(): HasMany
    {
        return $this->hasMany(FeedCalculation::class, 'created_by');
    }

    public function capacityCalculations(): HasMany
    {
        return $this->hasMany(CapacityCalculation::class, 'created_by');
    }

    public function formulationCalculations(): HasMany
    {
        return $this->hasMany(FormulationCalculation::class, 'created_by');
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'created_by');
    }
}