<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Kalkulator kebutuhan jagung untuk pakan dan kapasitas teoritis jumlah ayam.
 *
 * Kontrak tipe & validasi domain:
 * - chicken_count: wajib integer non-negatif (>= 0).
 * - planning_days: wajib integer positif (>= 1) untuk perencanaan operasional.
 * - capacity: output integer dibulatkan ke bawah (floor), dengan penjagaan overflow PHP_INT_MAX.
 * - feed_g_per_day: float non-negatif; tidak boleh 0 ketika chicken_count > 0 dan planning_days > 0,
 *   dan tidak boleh 0 pada perhitungan kapasitas (pembagian nol).
 * - maize_fraction: float pada [0.0, 1.0]; tidak boleh 0 pada perhitungan kapasitas (pembagian nol).
 * - available_maize_kg: float non-negatif (atau ActualFeedStock / HarvestAllocation); menolak ProductionEstimate
 *   dan ActualHarvestRecord yang belum dialokasikan sebagai pakan.
 * - WORKING_FEED_G_PER_DAY = 200.0 g/ekor/hari adalah konstanta kerja awal, bukan asumsi final ASA.
 */
final class FeedAndCapacityCalculator
{
    public const WORKING_FEED_G_PER_DAY = UnitSpec::WORKING_FEED_G_PER_DAY;

    /**
     * Menghitung kebutuhan jagung (kg):
     * feed_requirement_kg = chicken_count * feed_g_per_day * maize_fraction * planning_days / 1000
     *
     * @param int|string $chickenCount
     * @param int|float|string $feedGPerDay
     * @param int|float|string $maizeFraction
     * @param int|string $planningDays
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     */
    public function calculateFeedRequirementKg(
        mixed $chickenCount,
        mixed $feedGPerDay,
        mixed $maizeFraction,
        mixed $planningDays,
        array $units = []
    ): float {
        InputValidator::validateUnitsMap(
            $units,
            ['chicken_count', 'feed_g_per_day', 'maize_fraction', 'planning_days']
        );

        $chickens = InputValidator::requireNonNegativeInteger($chickenCount, 'chicken_count');
        $feed = InputValidator::requireNonNegativeFloat($feedGPerDay, 'feed_g_per_day');
        $fraction = InputValidator::requireProportion($maizeFraction, 'maize_fraction');
        $days = InputValidator::requirePositiveInteger($planningDays, 'planning_days');

        if ($chickens > 0 && $days > 0 && $feed === 0.0) {
            throw new CalculationException(
                'Konsumsi pakan (feed_g_per_day) tidak boleh bernilai 0 ketika jumlah ayam dan hari perencanaan positif.'
            );
        }

        $requirementKg = ((float) $chickens * $feed * $fraction * (float) $days) / 1000.0;

        return InputValidator::requireFiniteOutput($requirementKg, 'feed_requirement_kg');
    }

    /**
     * Pure mathematical method: menghitung kapasitas teoritis ayam (ekor, integer dibulatkan ke bawah):
     * capacity = floor(available_maize_kg * 1000 / (feed_g_per_day * maize_fraction * planning_days))
     *
     * Untuk alur operasional bisnis, gunakan calculateOperationalCapacity() yang mewajibkan
     * objek domain tervalidasi (ActualFeedStock atau HarvestAllocation).
     *
     * @param int|float|string $availableMaizeKg
     * @param int|float|string $feedGPerDay
     * @param int|float|string $maizeFraction
     * @param int|string $planningDays
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     */
    public function calculateCapacity(
        mixed $availableMaizeKg,
        mixed $feedGPerDay,
        mixed $maizeFraction,
        mixed $planningDays,
        array $units = []
    ): int {
        return $this->calculateCapacityDetails(
            $availableMaizeKg,
            $feedGPerDay,
            $maizeFraction,
            $planningDays,
            $units
        )['capacity'];
    }

    /**
     * Pure mathematical method: menghitung kapasitas sekaligus rincian kebutuhan jagung per ekor.
     * Tetap menolak ProductionEstimate, ActualHarvestRecord, serta array estimasi/belum dialokasikan.
     *
     * @param int|float|string $availableMaizeKg
     * @param int|float|string $feedGPerDay
     * @param int|float|string $maizeFraction
     * @param int|string $planningDays
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     * @return array{
     *     capacity: int,
     *     unit: string,
     *     available_maize_kg: float,
     *     feed_g_per_day: float,
     *     maize_fraction: float,
     *     planning_days: int,
     *     maize_requirement_per_chicken_kg: float
     * }
     */
    public function calculateCapacityDetails(
        mixed $availableMaizeKg,
        mixed $feedGPerDay,
        mixed $maizeFraction,
        mixed $planningDays,
        array $units = []
    ): array {
        InputValidator::validateUnitsMap(
            $units,
            ['available_maize_kg', 'feed_g_per_day', 'maize_fraction', 'planning_days']
        );

        $availableKg = ActualStockCalculator::rejectNonFeedDomainInputsAndRequireFloat(
            $availableMaizeKg,
            'available_maize_kg'
        );

        return $this->computeCapacityBreakdown($availableKg, $feedGPerDay, $maizeFraction, $planningDays);
    }

    /**
     * Operational/business method: menghitung kapasitas ayam hanya dari stok pakan aktual
     * yang tervalidasi asal-usulnya (ActualFeedStock atau HarvestAllocation).
     * Mustahil menerima ProductionEstimate, ActualHarvestRecord, atau angka skalar mentah.
     *
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     */
    public function calculateOperationalCapacity(
        ActualFeedStock|HarvestAllocation $availableFeedStock,
        mixed $feedGPerDay,
        mixed $maizeFraction,
        mixed $planningDays,
        array $units = []
    ): int {
        return $this->calculateOperationalCapacityDetails(
            $availableFeedStock,
            $feedGPerDay,
            $maizeFraction,
            $planningDays,
            $units
        )['capacity'];
    }

    /**
     * Operational/business method: menghitung kapasitas beserta rincian kebutuhan pakan
     * hanya dari objek domain stok aktual yang tervalidasi (ActualFeedStock atau HarvestAllocation).
     *
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     * @return array{
     *     capacity: int,
     *     unit: string,
     *     available_maize_kg: float,
     *     feed_g_per_day: float,
     *     maize_fraction: float,
     *     planning_days: int,
     *     maize_requirement_per_chicken_kg: float
     * }
     */
    public function calculateOperationalCapacityDetails(
        ActualFeedStock|HarvestAllocation $availableFeedStock,
        mixed $feedGPerDay,
        mixed $maizeFraction,
        mixed $planningDays,
        array $units = []
    ): array {
        InputValidator::validateUnitsMap(
            $units,
            ['available_maize_kg', 'feed_g_per_day', 'maize_fraction', 'planning_days']
        );

        $availableKg = ActualStockCalculator::resolveOperationalFeedStockQuantity($availableFeedStock);

        return $this->computeCapacityBreakdown($availableKg, $feedGPerDay, $maizeFraction, $planningDays);
    }

    /**
     * @return array{
     *     capacity: int,
     *     unit: string,
     *     available_maize_kg: float,
     *     feed_g_per_day: float,
     *     maize_fraction: float,
     *     planning_days: int,
     *     maize_requirement_per_chicken_kg: float
     * }
     */
    private function computeCapacityBreakdown(
        float $availableKg,
        mixed $feedGPerDay,
        mixed $maizeFraction,
        mixed $planningDays
    ): array {
        $feed = InputValidator::requireNonNegativeFloat($feedGPerDay, 'feed_g_per_day');
        $fraction = InputValidator::requireProportion($maizeFraction, 'maize_fraction');
        $days = InputValidator::requirePositiveInteger($planningDays, 'planning_days');

        $zeroDrivers = [];
        if ($feed === 0.0) {
            $zeroDrivers[] = 'feed_g_per_day';
        }
        if ($fraction === 0.0) {
            $zeroDrivers[] = 'maize_fraction';
        }

        if ($zeroDrivers !== []) {
            throw new CalculationException(
                sprintf(
                    'Pembagian nol pada perhitungan kapasitas: parameter %s bernilai 0 sehingga kebutuhan jagung per ekor menjadi 0.',
                    implode(', ', $zeroDrivers)
                )
            );
        }

        $denominatorGramsPerBird = $feed * $fraction * (float) $days;
        if (!is_finite($denominatorGramsPerBird) || $denominatorGramsPerBird <= 0.0) {
            throw new CalculationException(
                'Pembagian nol atau overflow pada perhitungan kebutuhan jagung per ekor per periode.'
            );
        }

        if ($availableKg === 0.0) {
            $capacity = 0;
        } else {
            $numeratorGrams = $availableKg * 1000.0;
            if (!is_finite($numeratorGrams)) {
                throw new CalculationException(
                    'Hasil perhitungan "capacity" melampaui batas numerik berhingga.'
                );
            }

            $rawCapacity = $numeratorGrams / $denominatorGramsPerBird;
            if (!is_finite($rawCapacity) || $rawCapacity >= (float) PHP_INT_MAX) {
                throw new CalculationException(
                    'Hasil perhitungan "capacity" melampaui batas bilangan bulat PHP yang dapat direpresentasikan.'
                );
            }

            $epsilon = min(1e-9, max(InputValidator::FLOAT_TOLERANCE, $rawCapacity * InputValidator::FLOAT_TOLERANCE));
            $flooredCapacity = floor($rawCapacity + $epsilon);
            if (!is_finite($flooredCapacity) || $flooredCapacity >= (float) PHP_INT_MAX) {
                throw new CalculationException(
                    'Hasil perhitungan "capacity" setelah pembulatan melampaui batas bilangan bulat PHP.'
                );
            }

            $capacity = (int) $flooredCapacity;
            if ($capacity < 0) {
                throw new CalculationException(
                    'Hasil perhitungan "capacity" mengalami overflow integer.'
                );
            }
        }

        return [
            'capacity' => $capacity,
            'unit' => UnitSpec::CHICKEN_COUNT,
            'available_maize_kg' => $availableKg,
            'feed_g_per_day' => $feed,
            'maize_fraction' => $fraction,
            'planning_days' => $days,
            'maize_requirement_per_chicken_kg' => InputValidator::requireFiniteOutput(
                $denominatorGramsPerBird / 1000.0,
                'maize_requirement_per_chicken_kg'
            ),
        ];
    }
}
