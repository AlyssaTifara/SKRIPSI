<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Value Object catatan total panen aktual sebelum alokasi pakan.
 *
 * Panen aktual yang belum dialokasikan secara eksplisit BUKAN stok pakan aktual
 * dan tidak dapat digunakan langsung untuk menambah stok pakan atau menghitung kapasitas ayam.
 */
final class ActualHarvestRecord
{
    public readonly float $totalHarvestKg;
    public readonly string $harvestDate;
    public readonly string $unit;
    public readonly bool $isEstimate;
    public readonly bool $isActualHarvest;
    public readonly bool $isActualStock;
    public readonly bool $allocatedAsFeed;
    public readonly bool $postHarvestLossDefaultApplied;

    /**
     * @param array<int, string> $notices
     */
    public function __construct(
        float $totalHarvestKg,
        string $harvestDate,
        public readonly array $notices = [],
    ) {
        $this->totalHarvestKg = InputValidator::requireNonNegativeFloat($totalHarvestKg, 'total_harvest_kg');
        $this->harvestDate = InputValidator::requireManualDate($harvestDate, 'harvest_date');
        $this->unit = UnitSpec::MASS_KG;
        $this->isEstimate = false;
        $this->isActualHarvest = true;
        $this->isActualStock = false;
        $this->allocatedAsFeed = false;
        $this->postHarvestLossDefaultApplied = false;
    }

    /**
     * @return array{
     *     total_harvest_kg: float,
     *     harvest_date: string,
     *     unit: string,
     *     is_estimate: false,
     *     is_actual_harvest: true,
     *     is_actual_stock: false,
     *     allocated_as_feed: false,
     *     post_harvest_loss_default_applied: false,
     *     notices: array<int, string>
     * }
     */
    public function toArray(): array
    {
        return [
            'total_harvest_kg' => $this->totalHarvestKg,
            'harvest_date' => $this->harvestDate,
            'unit' => $this->unit,
            'is_estimate' => false,
            'is_actual_harvest' => true,
            'is_actual_stock' => false,
            'allocated_as_feed' => false,
            'post_harvest_loss_default_applied' => false,
            'notices' => $this->notices,
        ];
    }
}
