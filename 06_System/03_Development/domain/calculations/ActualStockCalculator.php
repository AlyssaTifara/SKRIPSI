<?php

declare(strict_types=1);

namespace AsaSmartFarming\Domain\Calculations;

/**
 * Kalkulator dan pencatat panen aktual, alokasi pakan eksplisit, serta saldo stok aktual jagung.
 *
 * Batasan domain:
 * - Total panen aktual dicatat terlebih dahulu melalui recordActualHarvest() dengan tanggal panen manual
 *   tanpa otomatis dianggap sebagai stok pakan.
 * - Alokasi dilakukan eksplisit melalui allocateHarvest() dengan mencatat bagian untuk pakan,
 *   bagian untuk kebutuhan lain, dan sisa yang belum dialokasikan.
 * - Hanya kuantitas yang secara eksplisit dialokasikan dan benar-benar tersedia sebagai pakan
 *   yang boleh masuk ke stok pakan dan dipakai untuk perhitungan kapasitas ayam.
 * - Tidak menerapkan susut pascapanen default.
 * - Estimasi produksi lahan tidak pernah boleh masuk sebagai panen aktual atau stok pakan.
 */
final class ActualStockCalculator
{
    /**
     * Langkah 1: Mencatat total hasil panen aktual dari tanggal panen manual (YYYY-MM-DD),
     * sebelum dilakukan keputusan alokasi untuk pakan maupun kebutuhan lainnya.
     */
    public function recordActualHarvest(
        mixed $totalHarvestKg,
        string $manualHarvestDate,
        string $massUnit = UnitSpec::MASS_KG
    ): ActualHarvestRecord {
        InputValidator::requireUnit($massUnit, UnitSpec::MASS_KG, 'total_harvest_kg');
        $harvestKg = InputValidator::requireNonNegativeFloat($totalHarvestKg, 'total_harvest_kg');
        $validatedDate = InputValidator::requireManualDate($manualHarvestDate, 'harvest_date');

        $notices = [];
        if ($harvestKg === 0.0) {
            $notices[] = 'Total panen aktual bernilai 0 kg pada tanggal panen manual tersebut.';
        }

        return new ActualHarvestRecord(
            totalHarvestKg: $harvestKg,
            harvestDate: $validatedDate,
            notices: $notices,
        );
    }

    /**
     * Langkah 2: Melakukan alokasi eksplisit hasil panen aktual menjadi bagian pakan,
     * bagian kebutuhan lain, dan sisa belum dialokasikan.
     * Tidak ada nilai default yang menganggap seluruh panen otomatis dialokasikan sebagai pakan.
     */
    public function allocateHarvest(
        ActualHarvestRecord $harvest,
        mixed $allocatedForFeedKg,
        mixed $allocatedForOtherKg,
        string $feedUnit = UnitSpec::MASS_KG,
        string $otherUnit = UnitSpec::MASS_KG
    ): HarvestAllocation {
        InputValidator::requireUnit($feedUnit, UnitSpec::MASS_KG, 'allocated_for_feed_kg');
        InputValidator::requireUnit($otherUnit, UnitSpec::MASS_KG, 'allocated_for_other_kg');

        $feedKg = InputValidator::requireNonNegativeFloat($allocatedForFeedKg, 'allocated_for_feed_kg');
        $otherKg = InputValidator::requireNonNegativeFloat($allocatedForOtherKg, 'allocated_for_other_kg');

        $totalAllocated = InputValidator::requireFiniteOutput($feedKg + $otherKg, 'total_allocated_kg');
        $tolerance = InputValidator::scaleFloatTolerance($harvest->totalHarvestKg, $totalAllocated);

        if ($totalAllocated > $harvest->totalHarvestKg + $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Total alokasi (%s kg = %s pakan + %s kebutuhan lain) melebihi total panen aktual (%s kg).',
                    InputValidator::formatNumber($totalAllocated),
                    InputValidator::formatNumber($feedKg),
                    InputValidator::formatNumber($otherKg),
                    InputValidator::formatNumber($harvest->totalHarvestKg)
                )
            );
        }

        $unallocatedDiff = $harvest->totalHarvestKg - $totalAllocated;
        if ($unallocatedDiff <= 0.0 || abs($unallocatedDiff) <= $tolerance) {
            $unallocatedKg = 0.0;
        } else {
            $unallocatedKg = InputValidator::requireFiniteOutput($unallocatedDiff, 'unallocated_kg');
        }

        return new HarvestAllocation(
            harvest: $harvest,
            allocatedForFeedKg: $feedKg,
            allocatedForOtherKg: $otherKg,
            unallocatedKg: $unallocatedKg,
        );
    }

    /**
     * Membentuk catatan stok aktual pakan dari panen aktual dengan konfirmasi alokasi eksplisit
     * (tanpa nilai default yang menganggap otomatis dialokasikan ke pakan).
     *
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
    public function createActualHarvestStockEntry(
        mixed $actualFeedMaizeKg,
        string $manualHarvestDate,
        bool $allocatedAsFeed,
        string $massUnit = UnitSpec::MASS_KG
    ): array {
        if (!$allocatedAsFeed) {
            throw new CalculationException(
                'Stok pakan aktual hanya boleh dicatat dari jagung yang secara eksplisit dialokasikan sebagai pakan; gunakan recordActualHarvest() untuk mencatat panen non-pakan/belum dialokasikan.'
            );
        }

        $harvest = $this->recordActualHarvest($actualFeedMaizeKg, $manualHarvestDate, $massUnit);
        $feedKg = InputValidator::requirePositiveFloat($harvest->totalHarvestKg, 'allocated_for_feed_kg');

        return $this->allocateHarvest($harvest, $feedKg, 0.0, $massUnit, $massUnit)->toArray();
    }

    /**
     * Metode operasional: mencatat saldo awal stok fisik pakan terverifikasi (stock opname)
     * dengan tanggal opname manual (YYYY-MM-DD).
     */
    public function recordVerifiedOpeningStock(
        mixed $verifiedFeedKg,
        string $stocktakeDate,
        string $massUnit = UnitSpec::MASS_KG
    ): ActualFeedStock {
        InputValidator::requireUnit($massUnit, UnitSpec::MASS_KG, 'beginning_stock');
        $beginningKg = InputValidator::requireNonNegativeFloat($verifiedFeedKg, 'beginning_stock');
        InputValidator::requireManualDate($stocktakeDate, 'stocktake_date');

        return new ActualFeedStock(
            endingStockKg: $beginningKg,
            beginningStockKg: $beginningKg,
            stockInKg: 0.0,
            stockOutKg: 0.0,
        );
    }

    /**
     * Metode operasional: membentuk saldo stok pakan awal langsung dari hasil alokasi panen pakan.
     */
    public function createFeedStockFromAllocation(HarvestAllocation $allocation): ActualFeedStock
    {
        $feedInKg = $this->extractActualAvailableMaizeKg($allocation);

        return new ActualFeedStock(
            endingStockKg: $feedInKg,
            beginningStockKg: 0.0,
            stockInKg: $feedInKg,
            stockOutKg: 0.0,
        );
    }

    /**
     * Metode operasional (ketat tipe domain): menghitung mutasi stok pakan aktual dari
     * saldo stok tervalidasi (ActualFeedStock), opsional alokasi panen pakan (HarvestAllocation),
     * dan pengeluaran pakan (kg). Mustahil menerima ProductionEstimate, ActualHarvestRecord
     * yang belum dialokasikan, atau angka mentah tanpa asal-usul stok.
     *
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     */
    public function applyFeedStockMovement(
        ActualFeedStock $beginningStock,
        ?HarvestAllocation $feedAllocationIn,
        mixed $stockOutKg,
        array $units = []
    ): ActualFeedStock {
        InputValidator::validateUnitsMap(
            $units,
            ['beginning_stock', 'stock_in', 'stock_out']
        );

        $beginning = $beginningStock->endingStockKg;
        $in = $feedAllocationIn !== null
            ? $this->extractActualAvailableMaizeKg($feedAllocationIn)
            : 0.0;
        $out = InputValidator::requireNonNegativeFloat($stockOutKg, 'stock_out');

        return $this->buildValidatedStock($beginning, $in, $out);
    }

    /**
     * Alias metode operasional untuk applyFeedStockMovement().
     *
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     */
    public function calculateEndingStock(
        ActualFeedStock $beginningStock,
        ?HarvestAllocation $feedAllocationIn,
        mixed $stockOutKg,
        array $units = []
    ): ActualFeedStock {
        return $this->applyFeedStockMovement($beginningStock, $feedAllocationIn, $stockOutKg, $units);
    }

    /**
     * Pure mathematical method: menghitung rumus stok akhir jagung aktual (kg):
     * ending_stock = beginning_stock + stock_in - stock_out
     *
     * Tetap menolak ProductionEstimate dan ActualHarvestRecord apabila diteruskan secara keliru.
     *
     * @param int|float|string $beginningStockKg
     * @param int|float|string $stockInKg
     * @param int|float|string $stockOutKg
     * @param array<string, string> $units Peta satuan opsional untuk validasi eksplisit.
     */
    public function calculateEndingStockKg(
        mixed $beginningStockKg,
        mixed $stockInKg,
        mixed $stockOutKg,
        array $units = []
    ): float {
        InputValidator::validateUnitsMap(
            $units,
            ['beginning_stock', 'stock_in', 'stock_out']
        );

        $beginning = self::rejectNonFeedDomainInputsAndRequireFloat($beginningStockKg, 'beginning_stock');
        $in = self::rejectNonFeedDomainInputsAndRequireFloat($stockInKg, 'stock_in');
        $out = InputValidator::requireNonNegativeFloat($stockOutKg, 'stock_out');

        return $this->buildValidatedStock($beginning, $in, $out)->endingStockKg;
    }

    private function buildValidatedStock(float $beginning, float $in, float $out): ActualFeedStock
    {
        $availableStock = InputValidator::requireFiniteOutput($beginning + $in, 'available_stock');
        $tolerance = InputValidator::scaleFloatTolerance($availableStock, $out);

        if ($out > $availableStock + $tolerance) {
            throw new CalculationException(
                sprintf(
                    'Pengeluaran stok (stock_out = %s kg) melebihi stok tersedia (%s kg = %s + %s).',
                    InputValidator::formatNumber($out),
                    InputValidator::formatNumber($availableStock),
                    InputValidator::formatNumber($beginning),
                    InputValidator::formatNumber($in)
                )
            );
        }

        $diff = $availableStock - $out;
        $endingStock = ($diff <= 0.0 || abs($diff) <= $tolerance)
            ? 0.0
            : InputValidator::requireFiniteOutput($diff, 'ending_stock');

        return new ActualFeedStock(
            endingStockKg: $endingStock,
            beginningStockKg: $beginning,
            stockInKg: $in,
            stockOutKg: $out,
        );
    }

    /**
     * Mengekstrak dan memvalidasi ketat kuantitas jagung aktual yang dialokasikan sebagai pakan
     * dari HarvestAllocation atau array hasil alokasi panen aktual.
     *
     * Memvalidasi:
     * - bukan estimasi produksi (is_estimate !== true) dan bukan panen belum dialokasikan
     * - berstatus stok aktual (is_actual_stock === true)
     * - berstatus dialokasikan sebagai pakan (allocated_as_feed === true)
     * - bersatuan kanonik kg
     * - memiliki tanggal panen manual valid (YYYY-MM-DD)
     * - memiliki kuantitas available_for_feed_kg valid (> 0)
     *
     * @param HarvestAllocation|array<string, mixed>|ProductionEstimate|ActualHarvestRecord $record
     */
    public function extractActualAvailableMaizeKg(mixed $record): float
    {
        if ($record instanceof ProductionEstimate) {
            throw new CalculationException(
                'Estimasi produksi tidak boleh disamakan atau digunakan langsung sebagai stok aktual pakan.'
            );
        }

        if ($record instanceof ActualHarvestRecord) {
            throw new CalculationException(
                'Catatan panen aktual belum dialokasikan sebagai pakan; lakukan alokasi eksplisit melalui allocateHarvest() terlebih dahulu.'
            );
        }

        if ($record instanceof HarvestAllocation) {
            $data = $record->toArray();
        } elseif (is_array($record)) {
            $data = $record;
        } else {
            throw new CalculationException(
                sprintf(
                    'Record stok aktual tidak valid: diharapkan HarvestAllocation atau array terstruktur, diterima %s.',
                    get_debug_type($record)
                )
            );
        }

        if (($data['is_estimate'] ?? false) === true) {
            throw new CalculationException(
                'Estimasi produksi tidak boleh disamakan atau digunakan langsung sebagai stok aktual pakan.'
            );
        }

        if (($data['is_actual_stock'] ?? false) !== true) {
            if (array_key_exists('allocated_as_feed', $data) && $data['allocated_as_feed'] === false) {
                throw new CalculationException(
                    'Hasil panen aktual belum dialokasikan sebagai pakan (allocated_as_feed harus bernilai true, is_actual_stock bernilai false).'
                );
            }

            throw new CalculationException(
                'Record bukan merupakan stok aktual pakan (is_actual_stock harus bernilai true).'
            );
        }

        if (($data['allocated_as_feed'] ?? false) !== true) {
            throw new CalculationException(
                'Hasil panen aktual belum dialokasikan sebagai pakan (allocated_as_feed harus bernilai true).'
            );
        }

        if (!array_key_exists('unit', $data) || !is_string($data['unit'])) {
            throw new CalculationException(
                'Catatan stok aktual wajib mencantumkan satuan "unit" bertipe string ("kg").'
            );
        }
        InputValidator::requireUnit($data['unit'], UnitSpec::MASS_KG, 'unit');

        if (!array_key_exists('harvest_date', $data) || !is_string($data['harvest_date'])) {
            throw new CalculationException(
                'Catatan stok aktual hasil panen wajib mencantumkan tanggal panen manual "harvest_date" (YYYY-MM-DD).'
            );
        }
        InputValidator::requireManualDate($data['harvest_date'], 'harvest_date');

        if (!array_key_exists('available_for_feed_kg', $data)) {
            throw new CalculationException(
                'Catatan stok aktual tidak memiliki field "available_for_feed_kg".'
            );
        }

        return InputValidator::requirePositiveFloat($data['available_for_feed_kg'], 'available_for_feed_kg');
    }

    /**
     * Helper internal untuk metode rumus matematis murni agar menolak ProductionEstimate,
     * ActualHarvestRecord, serta array estimasi/panen belum dialokasikan.
     */
    public static function rejectNonFeedDomainInputsAndRequireFloat(mixed $input, string $fieldName): float
    {
        if ($input instanceof ProductionEstimate) {
            throw new CalculationException(
                sprintf(
                    'Input "%s" menolak ProductionEstimate: estimasi produksi tidak boleh diperlakukan sebagai stok pakan aktual.',
                    $fieldName
                )
            );
        }

        if ($input instanceof ActualHarvestRecord) {
            throw new CalculationException(
                sprintf(
                    'Input "%s" menolak ActualHarvestRecord: panen aktual harus dialokasikan sebagai pakan melalui allocateHarvest() terlebih dahulu.',
                    $fieldName
                )
            );
        }

        if (is_array($input)) {
            if (($input['is_estimate'] ?? false) === true) {
                throw new CalculationException(
                    sprintf(
                        'Input "%s" menolak array estimasi produksi: estimasi produksi tidak boleh digunakan sebagai stok pakan aktual.',
                        $fieldName
                    )
                );
            }

            if (($input['is_actual_harvest'] ?? false) === true && ($input['allocated_as_feed'] ?? false) !== true) {
                throw new CalculationException(
                    sprintf(
                        'Input "%s" menolak panen aktual yang belum dialokasikan sebagai pakan.',
                        $fieldName
                    )
                );
            }
        }

        return InputValidator::requireNonNegativeFloat($input, $fieldName);
    }

    /**
     * Mengekstrak stok pakan dari objek domain operasional yang sah (ActualFeedStock atau HarvestAllocation).
     */
    public static function resolveOperationalFeedStockQuantity(ActualFeedStock|HarvestAllocation $stock): float
    {
        if ($stock instanceof ActualFeedStock) {
            return $stock->endingStockKg;
        }

        return (new self())->extractActualAvailableMaizeKg($stock);
    }
}
