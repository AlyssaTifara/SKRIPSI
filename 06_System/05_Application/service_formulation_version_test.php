<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\FormulationCalculation;
use App\Services\FeedFormulationService;
use App\Services\FormulationCalculationService;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

$passed = 0;
$failed = 0;

function checkResult(string $label, bool $condition): void
{
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "[PASS] {$label}\n";
    } else {
        $failed++;
        echo "[FAIL] {$label}\n";
    }
}

DB::beginTransaction();

try {
    $user = User::create([
        'name' => 'Version Test User',
        'email' => 'version_test@example.com',
        'password' => 'temporary-password',
        'role' => 'kepala_petani',
    ]);

    $service = app(FeedFormulationService::class);

    $items = [
        ['ingredient_name' => 'Jagung', 'percentage' => 60],
        ['ingredient_name' => 'Soybean Meal', 'percentage' => 26.2],
        ['ingredient_name' => 'Sunflower Oil', 'percentage' => 3],
        ['ingredient_name' => 'Calcium Carbonate', 'percentage' => 8.8],
        ['ingredient_name' => 'Monocalcium Phosphate', 'percentage' => 1.2],
        ['ingredient_name' => 'Sodium Chloride', 'percentage' => 0.4],
        ['ingredient_name' => 'DL-Methionine', 'percentage' => 0.15],
        ['ingredient_name' => 'Vitamin Premix', 'percentage' => 0.12],
        ['ingredient_name' => 'TRT Poultry Pack', 'percentage' => 0.13],
    ];

    $first = $service->create([
        'formulation_name' => 'Version Test Formula',
        'source_name' => 'Test Source',
        'source_year' => 2023,
        'items' => $items,
    ]);

    checkResult(
        'Formulasi pertama berhasil dibuat sebagai versi 1',
        (int) $first->version === 1 && $first->items->count() === 9
    );

    $invalidRejected = false;

    try {
        $invalidItems = $items;
        $invalidItems[8]['percentage'] = 0.03;

        $service->create([
            'formulation_name' => 'Invalid Formula',
            'source_name' => 'Test Source',
            'source_year' => 2023,
            'items' => $invalidItems,
        ]);
    } catch (ValidationException $e) {
        $invalidRejected = true;
    }

    checkResult(
        'Formulasi dengan total bukan 100% ditolak',
        $invalidRejected
    );

    $calculation = app(FormulationCalculationService::class)->calculate([
        'formulation_id' => $first->id,
        'created_by' => $user->id,
        'maize_weight_kg' => 60,
    ]);

    $oldTotal = (float) $calculation->total_feed_kg;

    $newItems = $items;
    $newItems[0]['percentage'] = 55;
    $newItems[1]['percentage'] = 31.2;

    $second = $service->createNewVersion($first, [
        'items' => $newItems,
    ]);

    checkResult(
        'Versi baru dibuat dengan nomor versi 2',
        (int) $second->version === 2
    );

    $oldCalculation = FormulationCalculation::with('items')
        ->findOrFail($calculation->id);

    checkResult(
        'Riwayat perhitungan versi pertama tidak berubah',
        abs((float) $oldCalculation->total_feed_kg - $oldTotal) < 0.001
        && $oldCalculation->items->count() === 9
        && (int) $oldCalculation->formulation_id === (int) $first->id
    );

    echo "\nHASIL: {$passed} PASS | {$failed} FAIL\n";

} catch (Throwable $e) {
    $failed++;
    echo "[ERROR] " . get_class($e) . ': ' . $e->getMessage() . "\n";
} finally {
    DB::rollBack();
    echo "Database test transaction: ROLLED BACK\n";
}