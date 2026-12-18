<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Value Object hasil estimasi produksi jagung (kg).
 *
 * Objek ini secara eksplisit merepresentasikan ESTIMASI berbasis produktivitas (Mg/ha)
 * dan luas lahan (m2), BUKAN panen aktual dan BUKAN stok pakan aktual.
 */
final class ProductionEstimate
{
    public readonly bool $isEstimate;
    public readonly bool $isActualStock;
    public readonly bool $postHarvestLossDefaultApplied;
    public readonly string $unit;

    /**
     * @param array<int, string> $notices
     */
    public function __construct(
        float $productionKg,
        float $yieldMgHa,
        float $areaM2,
        public readonly bool $activePlot,
        public readonly array $notices = [],
    ) {
        $validYield = InputValidator::requireNonNegativeFloat($yieldMgHa, 'yield_mg_ha');
        $validArea = $activePlot
            ? InputValidator::requirePositiveFloat($areaM2, 'area_m2')
            : InputValidator::requireNonNegativeFloat($areaM2, 'area_m2');
        $validProduction = InputValidator::requireNonNegativeFloat($productionKg, 'production_kg');

        $expectedProduction = InputValidator::requireFiniteOutput(($validYield * $validArea) / 10.0, 'production_kg');
        $tolerance = InputValidator::scaleFloatTolerance($validProduction, $expectedProduction);
        if (abs($validProduction - $expectedProduction) > $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Invariant ProductionEstimate dilanggar: production_kg (%s) tidak cocok dengan yield_mg_ha * area_m2 / 10 (%s).',
                    InputValidator::formatNumber($validProduction),
                    InputValidator::formatNumber($expectedProduction)
                )
            );
        }

        $this->productionKg = $validProduction;
        $this->yieldMgHa = $validYield;
        $this->areaM2 = $validArea;
        $this->unit = UnitSpec::MASS_KG;
        $this->isEstimate = true;
        $this->isActualStock = false;
        $this->postHarvestLossDefaultApplied = false;
    }

    public readonly float $productionKg;
    public readonly float $yieldMgHa;
    public readonly float $areaM2;

    /**
     * @return array{
     *     production_kg: float,
     *     yield_mg_ha: float,
     *     area_m2: float,
     *     active_plot: bool,
     *     unit: string,
     *     is_estimate: true,
     *     is_actual_stock: false,
     *     post_harvest_loss_default_applied: false,
     *     notices: array<int, string>
     * }
     */
    public function toArray(): array
    {
        return [
            'production_kg' => $this->productionKg,
            'yield_mg_ha' => $this->yieldMgHa,
            'area_m2' => $this->areaM2,
            'active_plot' => $this->activePlot,
            'unit' => $this->unit,
            'is_estimate' => true,
            'is_actual_stock' => false,
            'post_harvest_loss_default_applied' => false,
            'notices' => $this->notices,
        ];
    }
}
