<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Kalkulator estimasi produksi jagung berdasarkan produktivitas (Mg/ha) dan luas lahan (m2).
 *
 * Batasan domain:
 * - Hasil adalah ESTIMASI produksi, BUKAN hasil panen aktual dan BUKAN stok aktual pakan.
 * - Tidak menerapkan susut pascapanen default.
 * - Jika ML digunakan di luar modul ini, perannya hanya memprediksi produktivitas (Mg/ha).
 * - Untuk petak budidaya aktif (activePlot = true), luas lahan (area_m2) wajib > 0.
 * - Produktivitas (yield_mg_ha) boleh bernilai 0 sebagai skenario gagal panen / hasil nol.
 */
final class ProductionEstimator
{
    /**
     * Menghitung estimasi produksi jagung (kg):
     * production_kg = yield_mg_ha * area_m2 / 10
     */
    public function estimateProductionKg(
        mixed $yieldMgHa,
        mixed $areaM2,
        string $yieldUnit = UnitSpec::YIELD_MG_HA,
        string $areaUnit = UnitSpec::AREA_M2,
        bool $activePlot = true
    ): float {
        return $this->estimateObject($yieldMgHa, $areaM2, $yieldUnit, $areaUnit, $activePlot)->productionKg;
    }

    /**
     * Mengembalikan hasil estimasi produksi dalam bentuk Value Object ProductionEstimate.
     */
    public function estimateObject(
        mixed $yieldMgHa,
        mixed $areaM2,
        string $yieldUnit = UnitSpec::YIELD_MG_HA,
        string $areaUnit = UnitSpec::AREA_M2,
        bool $activePlot = true
    ): ProductionEstimate {
        InputValidator::requireUnit($yieldUnit, UnitSpec::YIELD_MG_HA, 'yield_mg_ha');
        InputValidator::requireUnit($areaUnit, UnitSpec::AREA_M2, 'area_m2');

        $yield = InputValidator::requireNonNegativeFloat($yieldMgHa, 'yield_mg_ha');
        $area = $activePlot
            ? InputValidator::requirePositiveFloat($areaM2, 'area_m2')
            : InputValidator::requireNonNegativeFloat($areaM2, 'area_m2');

        $productionKg = InputValidator::requireFiniteOutput(($yield * $area) / 10.0, 'production_kg');

        $notices = [];
        if ($yield === 0.0) {
            $notices[] = 'Produktivitas (yield_mg_ha) bernilai 0 sehingga estimasi produksi adalah 0 kg.';
        }
        if ($area === 0.0) {
            $notices[] = 'Luas lahan (area_m2) bernilai 0 pada skenario non-aktif sehingga estimasi produksi adalah 0 kg.';
        }

        return new ProductionEstimate(
            productionKg: $productionKg,
            yieldMgHa: $yield,
            areaM2: $area,
            activePlot: $activePlot,
            notices: $notices,
        );
    }

    /**
     * Mengembalikan hasil estimasi produksi sebagai array terstruktur beserta metadata pemisah dari stok aktual.
     *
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
    public function estimate(
        mixed $yieldMgHa,
        mixed $areaM2,
        string $yieldUnit = UnitSpec::YIELD_MG_HA,
        string $areaUnit = UnitSpec::AREA_M2,
        bool $activePlot = true
    ): array {
        return $this->estimateObject($yieldMgHa, $areaM2, $yieldUnit, $areaUnit, $activePlot)->toArray();
    }
}
