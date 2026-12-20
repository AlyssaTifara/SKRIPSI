<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Plot;
use App\Models\PlantingCycle;
use App\Models\ActualHarvestRecord;
use App\Models\HarvestAllocation;
use App\Services\PlotService;
use App\Services\PlantingCycleService;
use App\Services\HarvestAllocationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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
        'email' => 'service-test-' . uniqid() . '@example.test',
        'password' => 'temporary-password',
    ]);

    // 1. PlotService: luas dihitung otomatis.
    $plot = app(PlotService::class)->create([
        'plot_code' => 'T' . date('ymdHis'),
        'length_m' => 6,
        'width_m' => 5,
    ]);

    checkResult(
        'Luas plot 6 x 5 otomatis menjadi 30 m2',
        (float) $plot->area_m2 === 30.0
    );

    // 2. PlantingCycleService: siklus pertama berhasil.
    $cycleService = app(PlantingCycleService::class);

    $cycle = $cycleService->create([
        'plot_id' => $plot->id,
        'created_by' => $user->id,
        'planted_at' => '2026-12-01',
        'expected_harvest_at' => '2027-01-01',
        'cultivation_system' => 'conventional',
    ]);

    checkResult(
        'Siklus pertama berhasil dibuat',
        $cycle->status === 'ongoing' && $cycle->cycle_number === 1
    );

    // Siklus kedua pada plot yang sama harus ditolak.
    $duplicateRejected = false;

    try {
        $cycleService->create([
            'plot_id' => $plot->id,
            'created_by' => $user->id,
            'planted_at' => '2027-01-02',
            'expected_harvest_at' => '2027-02-01',
            'cultivation_system' => 'conventional',
        ]);
    } catch (ValidationException) {
        $duplicateRejected = true;
    }

    checkResult(
        'Siklus kedua ditolak ketika siklus pertama masih ongoing',
        $duplicateRejected
    );

    // 3. HarvestAllocationService: alokasi dan koreksi.
    $harvest = ActualHarvestRecord::create([
        'planting_cycle_id' => $cycle->id,
        'recorded_by' => $user->id,
        'harvest_date' => '2027-01-01',
        'harvest_weight_kg' => 10.0,
        'notes' => 'Service test',
    ]);

    $allocationService = app(HarvestAllocationService::class);

    $allocation = $allocationService->allocate(
        $harvest,
        4.5,
        2.0,
        $user->id
    );

    checkResult(
        'Alokasi panen menghasilkan feed 4.5, other 2.0, sisa 3.5 kg',
        (float) $allocation->feed_kg === 4.5
        && (float) $allocation->other_kg === 2.0
        && (float) $allocation->unallocated_kg === 3.5
    );

    // Total alokasi melebihi panen harus ditolak.
    $overAllocationRejected = false;

    try {
        $allocationService->allocate(
            $harvest,
            9.0,
            2.0,
            $user->id
        );
    } catch (ValidationException) {
        $overAllocationRejected = true;
    }

    checkResult(
        'Alokasi melebihi total panen ditolak',
        $overAllocationRejected
    );

    // Koreksi harus memperbarui baris yang sama.
    $corrected = $allocationService->allocate(
        $harvest,
        5.0,
        2.0,
        $user->id
    );

    checkResult(
        'Koreksi alokasi memperbarui catatan yang sama',
        (float) $corrected->feed_kg === 5.0
        && (float) $corrected->unallocated_kg === 3.0
        && HarvestAllocation::where('harvest_record_id', $harvest->id)->count() === 1
    );

} catch (Throwable $exception) {
    echo "[ERROR] " . get_class($exception) . ': ' . $exception->getMessage() . "\n";
    $failed++;
} finally {
    DB::rollBack();
}

echo "\n============================\n";
echo "HASIL: {$passed} PASS | {$failed} FAIL\n";
echo "Database test transaction: ROLLED BACK\n";
echo "============================\n";

exit($failed > 0 ? 1 : 0);