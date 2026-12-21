<?php

namespace App\Services;

use App\Models\PlantingCycle;
use App\Models\ModelVersion;
use App\Models\PredictionRun;
use AsaSmartFarming\Domain\Calculations\ProductionEstimator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PredictionService
{
    public function __construct(
        private ProductionEstimator $estimator
    ) {}

    public function record(array $data): PredictionRun
    {
        $validated = Validator::make($data, [
            'planting_cycle_id' => ['required', 'integer', 'exists:planting_cycles,id'],
            'model_version_id' => ['required', 'integer', 'exists:model_versions,id'],
            'created_by' => ['required', 'integer', 'exists:users,id'],
            'predicted_yield' => ['required', 'numeric', 'min:0'],
            'input_snapshot' => ['required', 'array'],
        ])->validate();

        return DB::transaction(function () use ($validated) {
            $cycle = PlantingCycle::with('plot')
                ->lockForUpdate()
                ->findOrFail($validated['planting_cycle_id']);

            if ($cycle->status !== 'ongoing') {
                throw ValidationException::withMessages([
                    'planting_cycle_id' => 'Prediksi hanya dapat dicatat untuk siklus tanam yang masih berlangsung.',
                ]);
            }

            $modelVersion = ModelVersion::findOrFail(
                $validated['model_version_id']
            );

            $estimate = $this->estimator->estimateObject(
                $validated['predicted_yield'],
                $cycle->plot->area_m2
            );

            $run = PredictionRun::create([
                'planting_cycle_id' => $cycle->id,
                'model_version_id' => $modelVersion->id,
                'created_by' => $validated['created_by'],
                'predicted_yield' => $estimate->yieldMgHa,
                'input_snapshot' => $validated['input_snapshot'],
                'predicted_at' => now(),
            ]);

            $run->productionEstimate()->create([
                'area_m2' => $estimate->areaM2,
                'estimated_production_kg' => $estimate->productionKg,
                'calculated_at' => now(),
            ]);

            return $run->load('productionEstimate', 'modelVersion');
        });
    }
}