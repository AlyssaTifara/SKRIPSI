<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Value Object hasil alokasi eksplisit dari panen aktual.
 *
 * Memisahkan kuantitas yang dialokasikan untuk pakan ayam, dialokasikan untuk kebutuhan lain,
 * dan sisa yang belum dialokasikan. Hanya kuantitas pakan > 0 yang berstatus stok pakan aktual.
 */
final class HarvestAllocation
{
    public readonly float $allocatedForFeedKg;
    public readonly float $allocatedForOtherKg;
    public readonly float $unallocatedKg;
    public readonly string $harvestDate;
    public readonly string $unit;
    public readonly bool $isEstimate;
    public readonly bool $isActualStock;
    public readonly bool $allocatedAsFeed;
    public readonly bool $postHarvestLossDefaultApplied;

    public function __construct(
        public readonly ActualHarvestRecord $harvest,
        float $allocatedForFeedKg,
        float $allocatedForOtherKg,
        float $unallocatedKg,
    ) {
        $validFeed = InputValidator::requireNonNegativeFloat($allocatedForFeedKg, 'allocated_for_feed_kg');
        $validOther = InputValidator::requireNonNegativeFloat($allocatedForOtherKg, 'allocated_for_other_kg');
        $validUnallocated = InputValidator::requireNonNegativeFloat($unallocatedKg, 'unallocated_kg');

        $sumAllocated = InputValidator::requireFiniteOutput($validFeed + $validOther, 'total_allocated_kg');
        $sumAll = InputValidator::requireFiniteOutput($sumAllocated + $validUnallocated, 'total_harvest_kg');
        $tolerance = InputValidator::scaleFloatTolerance($harvest->totalHarvestKg, $sumAll, $sumAllocated);

        if ($sumAllocated > $harvest->totalHarvestKg + $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Invariant HarvestAllocation dilanggar: total alokasi (%s kg) melebihi total panen aktual (%s kg).',
                    InputValidator::formatNumber($sumAllocated),
                    InputValidator::formatNumber($harvest->totalHarvestKg)
                )
            );
        }

        if (abs($sumAll - $harvest->totalHarvestKg) > $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Invariant HarvestAllocation dilanggar: jumlah pakan + lain + belum dialokasikan (%s kg) harus sama dengan total panen aktual (%s kg).',
                    InputValidator::formatNumber($sumAll),
                    InputValidator::formatNumber($harvest->totalHarvestKg)
                )
            );
        }

        $this->allocatedForFeedKg = $validFeed;
        $this->allocatedForOtherKg = $validOther;
        $this->unallocatedKg = $validUnallocated;
        $this->harvestDate = $harvest->harvestDate;
        $this->unit = UnitSpec::MASS_KG;
        $this->isEstimate = false;
        $this->allocatedAsFeed = $validFeed > 0.0;
        $this->isActualStock = $this->allocatedAsFeed;
        $this->postHarvestLossDefaultApplied = false;
    }

    /**
     * @return array{
     *     total_harvest_kg: float,
     *     available_for_feed_kg: float,
     *     allocated_for_feed_kg: float,
     *     allocated_for_other_kg: float,
     *     unallocated_kg: float,
     *     harvest_date: string,
     *     unit: string,
     *     is_estimate: false,
     *     is_actual_stock: bool,
     *     allocated_as_feed: bool,
     *     post_harvest_loss_default_applied: false
     * }
     */
    public function toArray(): array
    {
        return [
            'total_harvest_kg' => $this->harvest->totalHarvestKg,
            'available_for_feed_kg' => $this->allocatedForFeedKg,
            'allocated_for_feed_kg' => $this->allocatedForFeedKg,
            'allocated_for_other_kg' => $this->allocatedForOtherKg,
            'unallocated_kg' => $this->unallocatedKg,
            'harvest_date' => $this->harvestDate,
            'unit' => $this->unit,
            'is_estimate' => false,
            'is_actual_stock' => $this->isActualStock,
            'allocated_as_feed' => $this->allocatedAsFeed,
            'post_harvest_loss_default_applied' => false,
        ];
    }
}
