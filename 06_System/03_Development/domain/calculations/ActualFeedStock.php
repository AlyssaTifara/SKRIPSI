<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Value Object saldo stok aktual jagung yang benar-benar tersedia sebagai pakan.
 */
final class ActualFeedStock
{
    public readonly float $endingStockKg;
    public readonly float $beginningStockKg;
    public readonly float $stockInKg;
    public readonly float $stockOutKg;
    public readonly string $unit;
    public readonly bool $isEstimate;
    public readonly bool $isActualStock;

    public function __construct(
        float $endingStockKg,
        float $beginningStockKg,
        float $stockInKg,
        float $stockOutKg,
    ) {
        $validBeginning = InputValidator::requireNonNegativeFloat($beginningStockKg, 'beginning_stock');
        $validIn = InputValidator::requireNonNegativeFloat($stockInKg, 'stock_in');
        $validOut = InputValidator::requireNonNegativeFloat($stockOutKg, 'stock_out');
        $validEnding = InputValidator::requireNonNegativeFloat($endingStockKg, 'ending_stock');

        $available = InputValidator::requireFiniteOutput($validBeginning + $validIn, 'available_stock');
        $tolerance = InputValidator::scaleFloatTolerance($available, $validOut, $validEnding);

        if ($validOut > $available + $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Invariant ActualFeedStock dilanggar: stock_out (%s kg) melebihi stok tersedia (%s kg).',
                    InputValidator::formatNumber($validOut),
                    InputValidator::formatNumber($available)
                )
            );
        }

        $expectedEnding = max(0.0, $available - $validOut);
        if (abs($validEnding - $expectedEnding) > $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Invariant ActualFeedStock dilanggar: ending_stock (%s kg) tidak konsisten dengan beginning + stock_in - stock_out (%s kg).',
                    InputValidator::formatNumber($validEnding),
                    InputValidator::formatNumber($expectedEnding)
                )
            );
        }

        $this->endingStockKg = $validEnding;
        $this->beginningStockKg = $validBeginning;
        $this->stockInKg = $validIn;
        $this->stockOutKg = $validOut;
        $this->unit = UnitSpec::MASS_KG;
        $this->isEstimate = false;
        $this->isActualStock = true;
    }

    /**
     * @return array{
     *     ending_stock_kg: float,
     *     beginning_stock_kg: float,
     *     stock_in_kg: float,
     *     stock_out_kg: float,
     *     unit: string,
     *     is_estimate: false,
     *     is_actual_stock: true
     * }
     */
    public function toArray(): array
    {
        return [
            'ending_stock_kg' => $this->endingStockKg,
            'beginning_stock_kg' => $this->beginningStockKg,
            'stock_in_kg' => $this->stockInKg,
            'stock_out_kg' => $this->stockOutKg,
            'unit' => $this->unit,
            'is_estimate' => false,
            'is_actual_stock' => true,
        ];
    }
}
