<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\PopulationUpdate;
use App\Models\FeedCalculation;
use App\Models\CapacityCalculation;
use App\Models\ActualHarvestRecord;
use App\Models\HarvestAllocation;
use App\Services\FeedCalculationService;
use App\Services\CapacityCalculationService;
use Illuminate\Support\Facades\DB;

$passed = 0;
$failed = 0;

function checkResult(string $name, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        echo "[PASS] {$name}\n";
        $passed++;
    } else {
        echo "[FAIL] {$name}\n";
        $failed++;
    }
}

DB::beginTransaction();

try {
    $user = User::create([
        'name' => 'Service Test',
        'email' => 'service-test-' . uniqid() . '@example.com',
        'password' => 'temporary-password',
    ]);

    $population = PopulationUpdate::create([
        'recorded_by' => $user->id,
        'population' => 100,
        'effective_at' => now(),
    ]);

    // Kebutuhan pakan: 100 ekor x 200 g x 7 hari.
    $feed = app(FeedCalculationService::class)->calculate([
        'population_update_id' => $population->id,
        'created_by' => $user->id,
        'feed_per_bird_g' => 200,
        'maize_percentage' => 36,
        'period_days' => 7,
    ]);

    checkResult(
        'Total pakan = 140 kg',
        abs((float) $feed->total_feed_kg - 140) < 0.001
    );

    checkResult(
        'Kebutuhan jagung = 50.4 kg',
        abs((float) $feed->maize_requirement_kg - 50.4) < 0.001
    );

    // Stok jagung aktual dari alokasi panen.
    $plot = App\Models\Plot::create([
        'plot_code' => 'T' . uniqid(),
        'length_m' => 6,
        'width_m' => 5,
        'area_m2' => 30,
    ]);

    $cycle = App\Models\PlantingCycle::create([
        'plot_id' => $plot->id,
        'created_by' => $user->id,
        'cycle_number' => 1,
        'planted_at' => '2026-12-01',
        'cultivation_system' => 'conventional',
        'status' => 'ongoing',
    ]);

    $harvest = ActualHarvestRecord::create([
        'planting_cycle_id' => $cycle->id,
        'recorded_by' => $user->id,
        'harvest_date' => '2026-12-20',
        'harvest_weight_kg' => 100,
    ]);

    HarvestAllocation::create([
        'harvest_record_id' => $harvest->id,
        'allocated_by' => $user->id,
        'feed_kg' => 100,
        'other_kg' => 0,
        'unallocated_kg' => 0,
        'allocated_at' => now(),
    ]);

    // Kapasitas: stok 100 kg, konsumsi 200 g,
    // jagung 36%, periode 30 hari.
    $capacity = app(CapacityCalculationService::class)->calculate([
        'created_by' => $user->id,
        'feed_per_bird_g' => 200,
        'maize_percentage' => 36,
        'period_days' => 30,
    ]);

    checkResult(
        'Stok jagung terbaca = 100 kg',
        abs((float) $capacity->available_maize_kg - 100) < 0.001
    );

    checkResult(
        'Kapasitas ayam = 46 ekor',
        (int) $capacity->estimated_capacity === 46
    );

    checkResult(
        'Snapshot sumber stok tersimpan',
        count($capacity->stock_snapshot['allocations'] ?? []) === 1
    );

} catch (Throwable $e) {
    $failed++;
    echo "[ERROR] " . get_class($e) . ': ' . $e->getMessage() . "\n";
} finally {
    DB::rollBack();
}

echo "\n============================\n";
echo "HASIL: {$passed} PASS | {$failed} FAIL\n";
echo "Database test transaction: ROLLED BACK\n";
echo "============================\n";
