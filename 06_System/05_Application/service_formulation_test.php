<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\FeedFormulation;
use App\Services\FormulationCalculationService;
use Illuminate\Validation\ValidationException;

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
        'name' => 'Test Formulation User',
        'email' => 'formulation_test@example.com',
        'password' => 'temporary-password',
        'role' => 'kepala_petani',
    ]);

    $ingredients = [
        ['Jagung', 60.00],
        ['Soybean Meal', 26.20],
        ['Sunflower Oil', 3.00],
        ['Calcium Carbonate', 8.80],
        ['Monocalcium Phosphate', 1.20],
        ['Sodium Chloride', 0.40],
        ['DL-Methionine', 0.15],
        ['Vitamin Premix', 0.12],
        ['TRT Poultry Pack', 0.13],
    ];

    $formulation = FeedFormulation::create([
        'formulation_name' => 'Gunjevic Test',
        'source_name' => 'Gunjevic et al.',
        'source_year' => 2023,
        'version' => 1,
    ]);

    foreach ($ingredients as [$name, $percentage]) {
        $formulation->items()->create([
            'ingredient_name' => $name,
            'percentage' => $percentage,
        ]);
    }

    $service = app(FormulationCalculationService::class);

    $result = $service->calculate([
        'formulation_id' => $formulation->id,
        'created_by' => $user->id,
        'maize_weight_kg' => 60,
    ]);

    checkResult(
        '60 kg jagung menghasilkan 100 kg total pakan',
        abs((float) $result->total_feed_kg - 100.000) < 0.001
    );

    checkResult(
        'Berat jagung pada hasil tetap 60 kg',
        abs((float) $result->items->firstWhere('ingredient_name', 'Jagung')->weight_kg - 60.000) < 0.001
    );

    checkResult(
        'Seluruh 9 bahan tersimpan dalam hasil perhitungan',
        $result->items->count() === 9
    );

    $soybean = $result->items->firstWhere('ingredient_name', 'Soybean Meal');

    checkResult(
        'Berat soybean meal dihitung menjadi 26.2 kg',
        abs((float) $soybean->weight_kg - 26.200) < 0.001
    );

    $invalidFormulation = FeedFormulation::create([
        'formulation_name' => 'Invalid Test',
        'source_name' => 'Test',
        'source_year' => 2023,
        'version' => 1,
    ]);

    foreach ($ingredients as $index => [$name, $percentage]) {
        $invalidFormulation->items()->create([
            'ingredient_name' => $name,
            'percentage' => $index === 8 ? 0.03 : $percentage,
        ]);
    }

    $rejected = false;

    try {
        $service->calculate([
            'formulation_id' => $invalidFormulation->id,
            'created_by' => $user->id,
            'maize_weight_kg' => 60,
        ]);
    } catch (ValidationException $e) {
        $rejected = true;
    }

    checkResult(
        'Formulasi dengan total persentase 99.9% ditolak',
        $rejected
    );

    echo "\nHASIL: {$passed} PASS | {$failed} FAIL\n";

} catch (Throwable $e) {
    $failed++;
    echo "[ERROR] " . get_class($e) . ': ' . $e->getMessage() . "\n";
} finally {
    DB::rollBack();
    echo "Database test transaction: ROLLED BACK\n";
}