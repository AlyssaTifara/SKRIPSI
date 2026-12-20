<?php

namespace App\Services;

use App\Models\ActualHarvestRecord as HarvestRecordModel;
use App\Models\PlantingCycle;
use AsaSmartFarming\Domain\Calculations\ActualStockCalculator;
use AsaSmartFarming\Domain\Calculations\CalculationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ActualHarvestService
{
    public function __construct(
        private ActualStockCalculator $calculator
    ) {}

    public function create(array $data): HarvestRecordModel
    {
        $validated = Validator::make($data, [
            'planting_cycle_id' => [
                'required', 'integer', 'exists:planting_cycles,id',
            ],
            'recorded_by' => [
                'required', 'integer', 'exists:users,id',
            ],
            'harvest_date' => ['required', 'date_format:Y-m-d'],
            'harvest_weight_kg' => [
                'required', 'numeric', 'min:0', 'max:999999999.9',
            ],
            'notes' => ['nullable', 'string', 'max:1000'],
        ])->validate();

        return DB::transaction(function () use ($validated) {
            $cycle = PlantingCycle::query()
                ->lockForUpdate()
                ->findOrFail($validated['planting_cycle_id']);

            if ($cycle->status !== 'ongoing') {
                throw ValidationException::withMessages([
                    'planting_cycle_id' => 'Panen hanya dapat dicatat pada siklus yang sedang berjalan.',
                ]);
            }

            if ($validated['harvest_date'] < $cycle->planted_at->format('Y-m-d')) {
                throw ValidationException::withMessages([
                    'harvest_date' => 'Tanggal panen tidak boleh sebelum tanggal tanam.',
                ]);
            }

            try {
                $this->calculator->recordActualHarvest(
                    $validated['harvest_weight_kg'],
                    $validated['harvest_date']
                );
            } catch (CalculationException $e) {
                throw ValidationException::withMessages([
                    'harvest_weight_kg' => $e->getMessage(),
                ]);
            }

            return HarvestRecordModel::create([
                'planting_cycle_id' => $cycle->id,
                'recorded_by' => $validated['recorded_by'],
                'harvest_date' => $validated['harvest_date'],
                'harvest_weight_kg' => $validated['harvest_weight_kg'],
                'notes' => $validated['notes'] ?? null,
            ]);
        });
    }
}
