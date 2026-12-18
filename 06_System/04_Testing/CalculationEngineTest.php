<?php

declare(strict_types=1);

require_once __DIR__ . '/../03_Development/domain/calculations/autoload.php';

use AsaSmartFarming\Domain\Calculations\ActualFeedStock;
use AsaSmartFarming\Domain\Calculations\ActualHarvestRecord;
use AsaSmartFarming\Domain\Calculations\ActualStockCalculator;
use AsaSmartFarming\Domain\Calculations\CalculationException;
use AsaSmartFarming\Domain\Calculations\FeedAndCapacityCalculator;
use AsaSmartFarming\Domain\Calculations\HarvestAllocation;
use AsaSmartFarming\Domain\Calculations\InputValidator;
use AsaSmartFarming\Domain\Calculations\ProductionEstimate;
use AsaSmartFarming\Domain\Calculations\ProductionEstimator;
use AsaSmartFarming\Domain\Calculations\UnitSpec;

/**
 * Runner pengujian PHP CLI native (tanpa dependensi eksternal) untuk calculation engine ASA.
 */
final class CalculationTestRunner
{
    private int $passed = 0;
    private int $failed = 0;

    public function run(string $name, callable $test): void
    {
        try {
            $test();
            $this->passed++;
            echo "[PASS] {$name}\n";
        } catch (Throwable $e) {
            $this->failed++;
            echo "[FAIL] {$name}: {$e->getMessage()}\n";
        }
    }

    public function assertSameFloat(float $expected, float $actual, string $message = '', float $epsilon = 1e-9): void
    {
        if (abs($expected - $actual) > $epsilon) {
            throw new RuntimeException(
                sprintf('%s (diharapkan %.12g, aktual %.12g)', $message !== '' ? $message : 'Nilai float tidak cocok', $expected, $actual)
            );
        }
    }

    public function assertSameInt(int $expected, int $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf('%s (diharapkan %d, aktual %d)', $message !== '' ? $message : 'Nilai integer tidak cocok', $expected, $actual)
            );
        }
    }

    public function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    public function assertThrowsCalculationException(callable $fn, string $expectedSubstring = ''): void
    {
        try {
            $fn();
        } catch (CalculationException $e) {
            if ($expectedSubstring !== '' && !str_contains(strtolower($e->getMessage()), strtolower($expectedSubstring))) {
                throw new RuntimeException(
                    sprintf('Pesan exception tidak memuat "%s". Pesan aktual: "%s"', $expectedSubstring, $e->getMessage())
                );
            }
            return;
        }

        throw new RuntimeException('Seharusnya melempar CalculationException, tetapi eksekusi berhasil.');
    }

    public function summaryExitCode(): int
    {
        $total = $this->passed + $this->failed;
        echo "\nRingkasan Pengujian: {$this->passed}/{$total} lulus, {$this->failed} gagal.\n";
        return $this->failed === 0 ? 0 : 1;
    }
}

$runner = new CalculationTestRunner();
$production = new ProductionEstimator();
$feedAndCapacity = new FeedAndCapacityCalculator();
$stock = new ActualStockCalculator();

// === PENGUJIAN WAJIB ===

$runner->run('Wajib 1: Estimasi produksi yield 3,5 Mg/ha x 90 m2 = 31,5 kg (tanpa susut default)', function () use ($runner, $production): void {
    $result = $production->estimate(3.5, 90);
    $runner->assertSameFloat(31.5, $result['production_kg']);
    $runner->assertTrue($result['is_estimate'] === true, 'Harus ditandai sebagai estimasi.');
    $runner->assertTrue($result['is_actual_stock'] === false, 'Estimasi tidak boleh ditandai sebagai stok aktual.');
    $runner->assertTrue($result['post_harvest_loss_default_applied'] === false, 'Tidak boleh ada susut default.');
});

$runner->run('Wajib 2: Estimasi produksi yield 3,5 Mg/ha x 30 m2 = 10,5 kg', function () use ($runner, $production): void {
    $kg = $production->estimateProductionKg(3.5, 30);
    $runner->assertSameFloat(10.5, $kg);
});

$runner->run('Wajib 3: Kebutuhan jagung 100 ayam x 200 g x 36% (0,36) x 30 hari = 216 kg', function () use ($runner, $feedAndCapacity): void {
    $runner->assertSameFloat(200.0, FeedAndCapacityCalculator::WORKING_FEED_G_PER_DAY);
    $kg = $feedAndCapacity->calculateFeedRequirementKg(100, FeedAndCapacityCalculator::WORKING_FEED_G_PER_DAY, 0.36, 30);
    $runner->assertSameFloat(216.0, $kg);
});

$runner->run('Wajib 4: Kapasitas stok 216 kg (200 g, 0,36, 30 hari) = 100 ayam', function () use ($runner, $feedAndCapacity): void {
    $capacity = $feedAndCapacity->calculateCapacity(216, FeedAndCapacityCalculator::WORKING_FEED_G_PER_DAY, 0.36, 30);
    $runner->assertSameInt(100, $capacity);
});

$runner->run('Wajib 5: Perhitungan stok akhir 50 + masuk 20 - keluar 15 = 55 kg', function () use ($runner, $stock): void {
    $ending = $stock->calculateEndingStockKg(50, 20, 15);
    $runner->assertSameFloat(55.0, $ending);
});

$runner->run('Wajib 6: Pengeluaran melebihi stok tersedia ditolak', function () use ($runner, $stock): void {
    $runner->assertThrowsCalculationException(
        fn () => $stock->calculateEndingStockKg(50, 20, 70.1),
        'melebihi stok tersedia'
    );
});

$runner->run('Wajib 7a: Input negatif ditolak pada seluruh modul perhitungan', function () use ($runner, $production, $feedAndCapacity, $stock): void {
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(-3.5, 90), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(-1e-13, 90), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(3.5, -90), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(-1, 200, 0.36, 30), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, -200, 0.36, 30), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.36, -30), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(-10, 200, 0.36, 30), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(-50, 20, 0), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(50, -20, 0), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(50, 20, -1), 'negatif');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(-1, '2026-10-15'), 'negatif');
});

$runner->run('Wajib 7b: Proporsi jagung di luar 0-1 ditolak', function () use ($runner, $feedAndCapacity): void {
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, -0.01, 30), '0 sampai 1');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 1.01, 30), '0 sampai 1');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 36, 30), '0 sampai 1');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(216, 200, 1.5, 30), '0 sampai 1');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(216, 200, -0.2, 30), '0 sampai 1');
});

// === PENGUJIAN KONTRAK TIPE DATA (INTEGER VS FLOAT & FORM STRING) ===

$runner->run('Kontrak tipe: chicken_count & planning_days wajib integer (termasuk string form integer valid), menolak float dan pecahan', function () use ($runner, $production, $feedAndCapacity, $stock): void {
    // String integer valid dari form diterima
    $runner->assertSameFloat(216.0, $feedAndCapacity->calculateFeedRequirementKg('100', '200', '0.36', '30'));
    $runner->assertSameInt(100, $feedAndCapacity->calculateCapacity('216.0', '200.0', '0.36', '30'));
    $runner->assertSameFloat(31.5, $production->estimateProductionKg('3.5', '90'));
    $runner->assertSameFloat(55.0, $stock->calculateEndingStockKg('50', '20', '15'));

    // Pecahan/float pada chicken_count ditolak
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(10.5, 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(10.0000000000001, 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(10.0, 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg('10.5', 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg('10.0000000000001', 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg('10.0', 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg('1e2', 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg('010', 200, 0.36, 30), 'integer');

    // Pecahan/float pada planning_days ditolak
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.36, 30.5), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(216, 200, 0.36, 30.0), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(216, 200, 0.36, '30.5'), 'integer');
});

// === PENGUJIAN NILAI NOL KONTEKSTUAL & PEMBAGIAN NOL ===

$runner->run('Validasi kontekstual nilai nol: menerima skenario nol valid dan menolak nol tidak valid', function () use ($runner, $production, $feedAndCapacity, $stock): void {
    // Yield = 0 valid (gagal panen / hasil nol)
    $estZeroYield = $production->estimate(0, 90);
    $runner->assertSameFloat(0.0, $estZeroYield['production_kg']);
    $runner->assertTrue(count($estZeroYield['notices']) === 1, 'Harus mencatat pemberitahuan nilai nol.');

    // Luas lahan = 0 ditolak untuk petak budidaya aktif, tetapi didukung jika activePlot = false
    $runner->assertThrowsCalculationException(
        fn () => $production->estimateProductionKg(3.5, 0),
        'lebih besar dari 0'
    );
    $estNonActiveZeroArea = $production->estimate(3.5, 0, UnitSpec::YIELD_MG_HA, UnitSpec::AREA_M2, false);
    $runner->assertSameFloat(0.0, $estNonActiveZeroArea['production_kg']);
    $runner->assertTrue(count($estNonActiveZeroArea['notices']) === 1, 'Harus mencatat notice skenario non-aktif area 0.');
    $estBothZero = $production->estimate(0, 0, UnitSpec::YIELD_MG_HA, UnitSpec::AREA_M2, false);
    $runner->assertTrue(count($estBothZero['notices']) === 2, 'Harus mencatat dua notice saat yield dan area keduanya 0.');

    // Kebutuhan pakan: chicken_count = 0 dan maize_fraction = 0 valid
    $runner->assertSameFloat(0.0, $feedAndCapacity->calculateFeedRequirementKg(0, 200, 0.36, 30));
    $runner->assertSameFloat(0.0, $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.0, 30));

    // planning_days = 0 ditolak pada perencanaan operasional
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.36, 0),
        'integer positif'
    );
    // feed_g_per_day = 0 ditolak ketika chicken_count > 0 dan planning_days > 0
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 0, 0.36, 30),
        'feed_g_per_day'
    );

    // Kapasitas stok 0 = 0 ayam; stok akhir 0 valid (termasuk 0.1 + 0.2 - 0.3)
    $runner->assertSameInt(0, $feedAndCapacity->calculateCapacity(0, 200, 0.36, 30));
    $runner->assertSameFloat(0.0, $stock->calculateEndingStockKg(0, 0, 0));
    $runner->assertSameFloat(0.0, $stock->calculateEndingStockKg(-0.0, '-0', 0));
    $runner->assertSameFloat(0.0, $stock->calculateEndingStockKg(0.1, 0.2, 0.3));
    $runner->assertSameFloat(0.0, $stock->calculateEndingStockKg(0.1, 0.7, 0.8));
    $runner->assertSameFloat(0.0, $stock->calculateEndingStockKg(50.1, 20.2, 70.3));
});

$runner->run('Pembagian nol dan hari tidak positif pada perhitungan kapasitas ditolak dengan pesan jelas', function () use ($runner, $feedAndCapacity): void {
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateCapacity(216, 0, 0.36, 30),
        'Pembagian nol'
    );
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateCapacity(216, 200, 0, 30),
        'maize_fraction'
    );
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateCapacity(216, 0, 0, 30),
        'feed_g_per_day, maize_fraction'
    );
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateCapacity(216, 200, 0.36, 0),
        'planning_days'
    );
});

// === REGRESI OVERFLOW PHP_INT_MAX, STOK NON-FINITE & TOLERANSI PRESISI ===

$runner->run('Regresi overflow PHP_INT_MAX pada integer dan kapasitas tidak menghasilkan nilai negatif', function () use ($runner, $feedAndCapacity): void {
    $floatIntMax = (float) PHP_INT_MAX; // 9223372036854775808.0 (2^63)
    $runner->assertThrowsCalculationException(
        fn () => InputValidator::requireNonNegativeInteger($floatIntMax, 'chicken_count'),
        'float'
    );
    $runner->assertThrowsCalculationException(
        fn () => InputValidator::requireNonNegativeInteger('9223372036854775808', 'chicken_count'),
        'batas bilangan bulat'
    );
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateCapacity($floatIntMax * 2.16, 200, 0.36, 30),
        'melampaui batas'
    );
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateCapacity(1e305, 200, 0.36, 30),
        'melampaui batas'
    );
});

$runner->run('Regresi stok: penjumlahan overflow, overdraw kecil (5e-13), stok mikro (1e-12) dan makro (1e12) akurat', function () use ($runner, $stock): void {
    $runner->assertThrowsCalculationException(
        fn () => $stock->calculateEndingStockKg(1e308, 1e308, 0),
        'melampaui batas'
    );
    $runner->assertThrowsCalculationException(
        fn () => $stock->calculateEndingStockKg(50, 20, 70.0000000000005),
        'melebihi stok tersedia'
    );
    // Nilai stok sangat kecil tidak terhapus menjadi 0.0 dan overdraw kecilnya tetap ditolak
    $runner->assertSameFloat(5e-13, $stock->calculateEndingStockKg(1e-12, 0, 5e-13), '', 1e-24);
    $runner->assertThrowsCalculationException(
        fn () => $stock->calculateEndingStockKg(1e-16, 0, 3e-16),
        'melebihi stok tersedia'
    );
    // Nilai stok sangat besar tetap menolak selisih overdraw melampaui ULP
    $runner->assertThrowsCalculationException(
        fn () => $stock->calculateEndingStockKg(1e12, 0, 1e12 + 0.001),
        'melebihi stok tersedia'
    );
});

$runner->run('Proporsi jagung dapat diubah & pembulatan ke bawah kapasitas akurat termasuk batas IEEE-754', function () use ($runner, $feedAndCapacity): void {
    $runner->assertSameInt(20, $feedAndCapacity->calculateCapacity(45, 120, 0.60, 30));
    $runner->assertSameInt(50, $feedAndCapacity->calculateCapacity(1.4, 200, 0.14, 1));
    $runner->assertSameInt(49, $feedAndCapacity->calculateCapacity(1.3999, 200, 0.14, 1));

    $details = $feedAndCapacity->calculateCapacityDetails(216, FeedAndCapacityCalculator::WORKING_FEED_G_PER_DAY, 0.36, 30);
    $runner->assertSameInt(100, $details['capacity']);
    $runner->assertSameFloat(2.16, $details['maize_requirement_per_chicken_kg']);
    $runner->assertTrue($details['unit'] === UnitSpec::CHICKEN_COUNT, 'Satuan kapasitas harus ekor.');
});

// === VALIDASI SATUAN & INPUT TIDAK VALID ===

$runner->run('Validasi satuan dan input tidak valid ditolak lintas modul', function () use ($runner, $production, $feedAndCapacity, $stock): void {
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(3500, 90, 'kg/ha', UnitSpec::AREA_M2), 'Mg/ha');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(3.5, 0.009, UnitSpec::YIELD_MG_HA, 'ha'), 'm2');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.36, 30, ['maize_fraction' => '%']), 'fraction');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.36, 30, ['feed_g_per_day' => 'kg/ekor/hari']), 'g/ekor/hari');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(100, 200, 0.36, 30, ['planning_days' => 'bulan']), 'hari');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(216, 200, 0.36, 30, ['available_maize_kg' => 'g']), 'kg');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(50, 20, 15, ['beginning_stock' => 'ton']), 'kg');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(50, 20, 15, ['stock_in' => 123]), 'string');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(50, 20, 15, ['unknown_field' => 'kg']), 'tidak dikenal');

    // Non-numerik, bool, null, NaN, Inf
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg('abc', 90), 'angka');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg('3,5', 90), 'angka');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(NAN, 90), 'berhingga');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(INF, 90), 'berhingga');
    $runner->assertThrowsCalculationException(fn () => $production->estimateProductionKg(null, 90), 'angka');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateFeedRequirementKg(true, 200, 0.36, 30), 'integer');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity(null, 200, 0.36, 30), 'angka');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(50, NAN, 10), 'berhingga');
});

// === PEMISAHAN PANEN AKTUAL, ALOKASI EKSPLISIT, DAN PENOLAKAN ESTIMASI ===

$runner->run('Desain panen aktual & alokasi eksplisit: panen tidak otomatis jadi stok pakan', function () use ($runner, $stock): void {
    $harvest = $stock->recordActualHarvest(40.0, '2026-10-15');
    $runner->assertTrue($harvest instanceof ActualHarvestRecord, 'Harus mengembalikan ActualHarvestRecord.');
    $runner->assertSameFloat(40.0, $harvest->totalHarvestKg);
    $runner->assertTrue($harvest->isActualStock === false, 'Panen mentah sebelum alokasi bukan stok pakan.');
    $runner->assertTrue($harvest->allocatedAsFeed === false, 'Panen mentah belum dialokasikan sebagai pakan.');

    // Alokasi sebagian untuk pakan (21,6 kg), kebutuhan lain (10 kg), sisa belum dialokasikan (8,4 kg)
    $allocation = $stock->allocateHarvest($harvest, 21.6, 10.0);
    $runner->assertTrue($allocation instanceof HarvestAllocation, 'Harus mengembalikan HarvestAllocation.');
    $runner->assertSameFloat(21.6, $allocation->allocatedForFeedKg);
    $runner->assertSameFloat(10.0, $allocation->allocatedForOtherKg);
    $runner->assertSameFloat(8.4, $allocation->unallocatedKg);
    $runner->assertTrue($allocation->isActualStock === true, 'Alokasi pakan > 0 harus berstatus stok aktual.');
    $runner->assertTrue($allocation->allocatedAsFeed === true, 'Alokasi pakan > 0 harus bertanda dialokasikan untuk pakan.');
    $runner->assertSameFloat(21.6, $stock->extractActualAvailableMaizeKg($allocation));

    // Alokasi melebihi total panen ditolak
    $runner->assertThrowsCalculationException(
        fn () => $stock->allocateHarvest($harvest, 25.0, 20.0),
        'melebihi total panen aktual'
    );

    // Alokasi 0 kg untuk pakan (semua untuk kebutuhan lain) tidak berstatus stok pakan
    $nonFeedAllocation = $stock->allocateHarvest($harvest, 0.0, 40.0);
    $runner->assertTrue($nonFeedAllocation->allocatedAsFeed === false, 'Alokasi 0 kg pakan tidak boleh bertanda dialokasikan ke pakan.');
    $runner->assertTrue($nonFeedAllocation->isActualStock === false, 'Alokasi 0 kg pakan tidak boleh menjadi stok pakan.');
    $runner->assertThrowsCalculationException(
        fn () => $stock->extractActualAvailableMaizeKg($nonFeedAllocation),
        'allocated_as_feed'
    );
});

$runner->run('Validasi ketat extractActualAvailableMaizeKg(), tanggal kalender, Value Object invariants, dan penolakan estimasi', function () use ($runner, $production, $stock, $feedAndCapacity): void {
    $estimateObj = $production->estimateObject(3.5, 90);
    $estimateArr = $production->estimate(3.5, 90);
    $unallocatedHarvest = $stock->recordActualHarvest(31.5, '2026-10-15');
    $openingStock = $stock->recordVerifiedOpeningStock(0.0, '2026-10-01');

    // Estimasi produksi & panen belum dialokasikan ditolak di pure helper maupun metode operasional
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg($estimateObj), 'Estimasi produksi');
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg($estimateArr), 'Estimasi produksi');
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg($unallocatedHarvest), 'belum dialokasikan');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(0, $estimateObj, 0), 'ProductionEstimate');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(0, $estimateArr, 0), 'estimasi produksi');
    $runner->assertThrowsCalculationException(fn () => $stock->calculateEndingStockKg(0, $unallocatedHarvest, 0), 'ActualHarvestRecord');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity($estimateObj, 200, 0.36, 30), 'ProductionEstimate');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity($estimateArr, 200, 0.36, 30), 'estimasi produksi');
    $runner->assertThrowsCalculationException(fn () => $feedAndCapacity->calculateCapacity($unallocatedHarvest, 200, 0.36, 30), 'ActualHarvestRecord');

    // Metode operasional wajib menolak ProductionEstimate, ActualHarvestRecord, dan skalar mentah pada level tipe (TypeError)
    $assertTypeError = static function (callable $fn, string $label): void {
        try {
            $fn();
        } catch (\TypeError) {
            return;
        }
        throw new RuntimeException("Seharusnya melempar TypeError untuk {$label}.");
    };
    $assertTypeError(fn () => $stock->applyFeedStockMovement($openingStock, $estimateObj, 0), 'ProductionEstimate ke stok');
    $assertTypeError(fn () => $stock->applyFeedStockMovement($openingStock, $unallocatedHarvest, 0), 'ActualHarvestRecord ke stok');
    $assertTypeError(fn () => $stock->applyFeedStockMovement(20.0, null, 5.0), 'skalar mentah ke beginningStock');
    $assertTypeError(fn () => $stock->applyFeedStockMovement($openingStock, 20.0, 5.0), 'skalar mentah ke feedAllocationIn');
    $assertTypeError(fn () => $feedAndCapacity->calculateOperationalCapacity($estimateObj, 200, 0.36, 30), 'ProductionEstimate ke kapasitas operasional');
    $assertTypeError(fn () => $feedAndCapacity->calculateOperationalCapacity($unallocatedHarvest, 200, 0.36, 30), 'ActualHarvestRecord ke kapasitas operasional');
    $assertTypeError(fn () => $feedAndCapacity->calculateOperationalCapacity(216.0, 200, 0.36, 30), 'skalar mentah ke kapasitas operasional');

    // Value Object menjaga invariant sendiri jika dikonstruksi langsung
    $runner->assertThrowsCalculationException(fn () => new ProductionEstimate(31.5, 3.5, 0.0, true), 'lebih besar dari 0');
    $runner->assertThrowsCalculationException(fn () => new ProductionEstimate(99.0, 3.5, 90.0, true), 'Invariant ProductionEstimate');
    $runner->assertThrowsCalculationException(fn () => new ActualHarvestRecord(-1.0, '2026-10-15'), 'negatif');
    $runner->assertThrowsCalculationException(fn () => new ActualHarvestRecord(10.0, '2026-02-29'), 'kalender');
    $runner->assertThrowsCalculationException(fn () => new HarvestAllocation($unallocatedHarvest, 20.0, 10.0, 5.0), 'Invariant HarvestAllocation');
    $runner->assertThrowsCalculationException(fn () => new ActualFeedStock(10.0, 50.0, 20.0, 30.0), 'Invariant ActualFeedStock');
    $runner->assertThrowsCalculationException(fn () => new ActualFeedStock(0.0, 10.0, 0.0, 15.0), 'Invariant ActualFeedStock');

    // Array rusak / tidak memenuhi kontrak ketat ditolak
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg([]), 'is_actual_stock');
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg([
        'is_estimate' => false,
        'is_actual_stock' => true,
        'allocated_as_feed' => false,
        'unit' => 'kg',
        'harvest_date' => '2026-10-15',
        'available_for_feed_kg' => 20,
    ]), 'allocated_as_feed');
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg([
        'is_estimate' => false,
        'is_actual_stock' => true,
        'allocated_as_feed' => true,
        'unit' => 'gram',
        'harvest_date' => '2026-10-15',
        'available_for_feed_kg' => 20,
    ]), 'kg');
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg([
        'is_estimate' => false,
        'is_actual_stock' => true,
        'allocated_as_feed' => true,
        'unit' => 'kg',
        'harvest_date' => '2026-1-5',
        'available_for_feed_kg' => 20,
    ]), 'tidak valid');
    $runner->assertThrowsCalculationException(fn () => $stock->extractActualAvailableMaizeKg([
        'is_estimate' => false,
        'is_actual_stock' => true,
        'allocated_as_feed' => true,
        'unit' => 'kg',
        'harvest_date' => '2026-10-15',
        'available_for_feed_kg' => 0,
    ]), 'lebih besar dari 0');

    // Tanggal panen manual divalidasi secara kalender (termasuk kabisat dan tahun 0000)
    $runner->assertTrue($stock->recordActualHarvest(10.0, '2024-02-29')->harvestDate === '2024-02-29', 'Tanggal kabisat 2024-02-29 harus valid.');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(25.5, ''), 'wajib diinput manual');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(25.5, '   '), 'wajib diinput manual');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(25.5, '2026-02-29'), 'kalender');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(25.5, '2026-04-31'), 'kalender');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(25.5, '0000-01-01'), 'kalender');
    $runner->assertThrowsCalculationException(fn () => $stock->recordActualHarvest(25.5, '15-10-2026'), 'tidak valid');
    $runner->assertThrowsCalculationException(
        fn () => $stock->createActualHarvestStockEntry(25.5, '2026-10-15', false),
        'eksplisit dialokasikan sebagai pakan'
    );

    $explicitEntry = $stock->createActualHarvestStockEntry(25.5, '2026-10-15', true);
    $runner->assertSameFloat(25.5, $stock->extractActualAvailableMaizeKg($explicitEntry));
});

// === INTEGRATION TEST ALUR PENUH ===

$runner->run('Integration test: panen aktual -> alokasi sebagian pakan -> stok masuk -> pengeluaran pakan -> saldo akhir -> kapasitas', function () use ($runner, $production, $stock, $feedAndCapacity): void {
    // Estimasi tetap terpisah dari alur aktual
    $estimate = $production->estimateObject(4.0, 90);
    $runner->assertSameFloat(36.0, $estimate->productionKg);
    $runner->assertTrue($estimate instanceof ProductionEstimate, 'Estimasi harus bertipe ProductionEstimate.');

    // 1. Catat total panen aktual (mis. hasil berbeda dari estimasi: 50 kg pada tanggal panen manual)
    $harvest = $stock->recordActualHarvest(50.0, '2026-11-20');
    // 2. Alokasi eksplisit: 30 kg untuk pakan ayam, 12 kg untuk kebutuhan lain, 8 kg belum dialokasikan
    $feedAllocation = $stock->allocateHarvest($harvest, 30.0, 12.0);
    $runner->assertSameFloat(8.0, $feedAllocation->unallocatedKg);

    // Pastikan alokasi 0 kg pakan tidak boleh masuk jalur operasional kapasitas atau stok
    $nonFeedAllocation = $stock->allocateHarvest($harvest, 0.0, 50.0);
    $runner->assertThrowsCalculationException(
        fn () => $feedAndCapacity->calculateOperationalCapacity($nonFeedAllocation, 200, 0.36, 30),
        'allocated_as_feed'
    );

    // 3. Saldo stok awal terverifikasi 20 kg + stok masuk dari alokasi pakan 30 kg - pengeluaran pakan 6,8 kg = 43,2 kg
    $openingStock = $stock->recordVerifiedOpeningStock(20.0, '2026-11-19');
    $endingStock = $stock->applyFeedStockMovement($openingStock, $feedAllocation, 6.8);
    $runner->assertTrue($endingStock instanceof ActualFeedStock, 'Hasil hitung stok harus bertipe ActualFeedStock.');
    $runner->assertSameFloat(43.2, $endingStock->endingStockKg);

    // 4. Hitung kapasitas ayam operasional dari saldo stok pakan aktual (43,2 kg; 200 g/ekor/hari; 36% jagung; 30 hari = 20 ekor)
    $capacityDetails = $feedAndCapacity->calculateOperationalCapacityDetails(
        $endingStock,
        FeedAndCapacityCalculator::WORKING_FEED_G_PER_DAY,
        0.36,
        30
    );
    $runner->assertSameInt(20, $capacityDetails['capacity']);
    $runner->assertSameFloat(2.16, $capacityDetails['maize_requirement_per_chicken_kg']);

    // 5. Pengeluaran stok hari berikutnya tanpa panen baru (feedAllocationIn = null) dan kapasitas langsung dari HarvestAllocation
    $nextStock = $stock->applyFeedStockMovement($endingStock, null, 3.2);
    $runner->assertSameFloat(40.0, $nextStock->endingStockKg);

    $stockFromAllocOnly = $stock->createFeedStockFromAllocation($feedAllocation);
    $runner->assertSameFloat(30.0, $stockFromAllocOnly->endingStockKg);
    $runner->assertSameInt(13, $feedAndCapacity->calculateOperationalCapacity($feedAllocation, 200, 0.36, 30));
});

exit($runner->summaryExitCode());
