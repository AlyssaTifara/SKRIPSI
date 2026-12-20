<?php

namespace App\Services;

use App\Models\CapacityCalculation;
use App\Models\HarvestAllocation as HarvestAllocationRecord;
use AsaSmartFarming\Domain\Calculations\ActualFeedStock;
use AsaSmartFarming\Domain\Calculations\ActualStockCalculator;
use AsaSmartFarming\Domain\Calculations\CalculationException;
use AsaSmartFarming\Domain\Calculations\FeedAndCapacityCalculator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CapacityCalculationService
{
    public function __construct(
        private readonly FeedAndCapacityCalculator $calculator,
        private readonly ActualStockCalculator $stockCalculator
    ) {}

    public function calculate(array $data): CapacityCalculation
    {
        $data = array_merge([
            'feed_per_bird_g' => 200,
        ], $data);

        $validated = Validator::make($data, [
            'created_by' => ['required', 'integer', 'exists:users,id'],
            'feed_per_bird_g' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'maize_percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'period_days' => ['required', 'integer', 'min:1', 'max:36500'],
        ])->validate();

        return DB::transaction(function () use ($validated) {
            $allocations = HarvestAllocationRecord::query()
                ->with('harvestRecord')
                ->where('feed_kg', '>', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $stock = null;
            $stockSources = [];

            foreach ($allocations as $record) {
                if (!$record->harvestRecord) {
                    continue;
                }

                try {
                    $harvest = $this->stockCalculator->recordActualHarvest(
                        $record->harvestRecord->harvest_weight_kg,
                        $record->harvestRecord->harvest_date->format('Y-m-d')
                    );

                    $allocation = $this->stockCalculator->allocateHarvest(
                        $harvest,
                        $record->feed_kg,
                        $record->other_kg
                    );

                    if ($stock === null) {
                        $stock = $this->stockCalculator
                            ->createFeedStockFromAllocation($allocation);
                    } else {
                        $stock = $this->stockCalculator->applyFeedStockMovement(
                            $stock,
                            $allocation,
                            0
                        );
                    }
                } catch (CalculationException $exception) {
                    throw ValidationException::withMessages([
                        'stock' => 'Data alokasi panen tidak valid: '
                            . $exception->getMessage(),
                    ]);
                }

                $stockSources[] = [
                    'allocation_id' => $record->id,
                    'harvest_record_id' => $record->harvest_record_id,
                    'feed_kg' => (float) $record->feed_kg,
                ];
            }

            // Stok kosong tetap merupakan kondisi valid: kapasitas = 0.
            if ($stock === null) {
                $stock = new ActualFeedStock(
                    endingStockKg: 0.0,
                    beginningStockKg: 0.0,
                    stockInKg: 0.0,
                    stockOutKg: 0.0
                );
            }

            $feedPerBird = (float) $validated['feed_per_bird_g'];
            $maizePercentage = (float) $validated['maize_percentage'];
            $maizeFraction = $maizePercentage / 100;
            $days = (int) $validated['period_days'];

            try {
                $details = $this->calculator->calculateOperationalCapacityDetails(
                    $stock,
                    $feedPerBird,
                    $maizeFraction,
                    $days
                );
            } catch (CalculationException $exception) {
                throw ValidationException::withMessages([
                    'calculation' => $exception->getMessage(),
                ]);
            }

            return CapacityCalculation::create([
                'created_by' => $validated['created_by'],
                'available_maize_kg' => number_format(
                    $details['available_maize_kg'],
                    1,
                    '.',
                    ''
                ),
                'stock_snapshot' => [
                    'source' => 'actual_harvest_allocations',
                    'allocations' => $stockSources,
                    'captured_at' => now()->toIso8601String(),
                ],
                'feed_per_bird_g' => $feedPerBird,
                'maize_percentage' => $maizePercentage,
                'period_days' => $days,
                'estimated_capacity' => $details['capacity'],
                'calculated_at' => now(),
            ]);
        });
    }
}
