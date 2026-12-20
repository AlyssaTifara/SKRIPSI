<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActualHarvestRecord;
use App\Models\HarvestAllocation as HarvestAllocationModel;
use AsaSmartFarming\Domain\Calculations\ActualStockCalculator;
use AsaSmartFarming\Domain\Calculations\CalculationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class HarvestAllocationService
{
    public function __construct(
        private readonly ActualStockCalculator $calculator
    ) {
    }

    public function allocate(
        ActualHarvestRecord $harvestRecord,
        mixed $feedKg,
        mixed $otherKg,
        int $allocatedBy
    ): HarvestAllocationModel {
        $validated = Validator::make([
            'feed_kg' => $feedKg,
            'other_kg' => $otherKg,
            'allocated_by' => $allocatedBy,
        ], [
            'feed_kg' => ['required', 'numeric', 'min:0'],
            'other_kg' => ['required', 'numeric', 'min:0'],
            'allocated_by' => ['required', 'integer', 'exists:users,id'],
        ])->validate();

        $this->validateMassPrecision($validated['feed_kg'], 'feed_kg');
        $this->validateMassPrecision($validated['other_kg'], 'other_kg');

        return DB::transaction(function () use ($harvestRecord, $validated) {
            $lockedHarvest = ActualHarvestRecord::query()
                ->lockForUpdate()
                ->findOrFail($harvestRecord->id);

            try {
                $domainHarvest = $this->calculator->recordActualHarvest(
                    (float) $lockedHarvest->harvest_weight_kg,
                    $lockedHarvest->harvest_date->format('Y-m-d')
                );

                $allocation = $this->calculator->allocateHarvest(
                    $domainHarvest,
                    (float) $validated['feed_kg'],
                    (float) $validated['other_kg']
                );
            } catch (CalculationException $exception) {
                throw ValidationException::withMessages([
                    'allocation' => $exception->getMessage(),
                ]);
            }

            return HarvestAllocationModel::updateOrCreate(
                ['harvest_record_id' => $lockedHarvest->id],
                [
                    'allocated_by' => $validated['allocated_by'],
                    'feed_kg' => number_format(
                        $allocation->allocatedForFeedKg,
                        1,
                        '.',
                        ''
                    ),
                    'other_kg' => number_format(
                        $allocation->allocatedForOtherKg,
                        1,
                        '.',
                        ''
                    ),
                    'unallocated_kg' => number_format(
                        $allocation->unallocatedKg,
                        1,
                        '.',
                        ''
                    ),
                    'allocated_at' => now(),
                ]
            );
        });
    }

    private function validateMassPrecision(
        mixed $value,
        string $field
    ): void {
        $value = (string) $value;

        if (!preg_match('/^\d+(?:\.\d)?$/', $value)) {
            throw ValidationException::withMessages([
                $field => 'Berat harus menggunakan maksimal satu angka di belakang koma (kelipatan 0,1 kg).',
            ]);
        }
    }
}