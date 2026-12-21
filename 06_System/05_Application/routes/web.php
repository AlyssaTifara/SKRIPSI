
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PlotController;
use App\Http\Controllers\PlantingCycleController;
use App\Http\Controllers\PredictionController;
use App\Http\Controllers\ActualHarvestController;
use App\Http\Controllers\HarvestAllocationController;
use App\Http\Controllers\FeedCalculationController;
use App\Http\Controllers\CapacityCalculationController;
use App\Http\Controllers\FeedFormulationController;
use App\Http\Controllers\FormulationCalculationController;
use App\Http\Controllers\PopulationUpdateController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/plots', [PlotController::class, 'index'])
        ->name('plots.index');
    Route::post('/plots', [PlotController::class, 'store'])
        ->name('plots.store');
    Route::put('/plots/{plot}', [PlotController::class, 'update'])
        ->name('plots.update');

    Route::get('/planting-cycles', [PlantingCycleController::class, 'index'])
        ->name('planting-cycles.index');
    Route::post('/planting-cycles', [PlantingCycleController::class, 'store'])
        ->name('planting-cycles.store');
    Route::patch('/planting-cycles/{plantingCycle}/complete', [PlantingCycleController::class, 'complete'])
        ->name('planting-cycles.complete');
    Route::patch('/planting-cycles/{plantingCycle}/cancel', [PlantingCycleController::class, 'cancel'])
        ->name('planting-cycles.cancel');

    Route::get('/predictions', [PredictionController::class, 'index'])
        ->name('predictions.index');
    Route::post('/predictions', [PredictionController::class, 'store'])
        ->name('predictions.store');
    Route::post('/model-versions', [PredictionController::class, 'storeModelVersion'])
        ->name('model-versions.store');

    Route::get('/harvests', [ActualHarvestController::class, 'index'])
        ->name('harvests.index');
    Route::post('/harvests', [ActualHarvestController::class, 'store'])
        ->name('harvests.store');
    Route::post('/harvests/{harvestRecord}/allocation', [HarvestAllocationController::class, 'store'])
        ->name('harvests.allocation.store');

    Route::get('/feed-calculations', [FeedCalculationController::class, 'index'])
        ->name('feed-calculations.index');
    Route::post('/feed-calculations', [FeedCalculationController::class, 'store'])
        ->name('feed-calculations.store');

    Route::get('/capacity-calculations', [CapacityCalculationController::class, 'index'])
        ->name('capacity-calculations.index');
    Route::post('/capacity-calculations', [CapacityCalculationController::class, 'store'])
        ->name('capacity-calculations.store');

    Route::get('/population-updates', [PopulationUpdateController::class, 'index'])
        ->name('population-updates.index');
    Route::post('/population-updates', [PopulationUpdateController::class, 'store'])
        ->name('population-updates.store');

    // Referensi formulasi pakan: read-only
    Route::get('/formulations', [FeedFormulationController::class, 'index'])
        ->name('formulations.index');

    // Kalkulasi formulasi pakan
    Route::get('/formulation-calculations', [FormulationCalculationController::class, 'index'])
        ->name('formulation-calculations.index');
    Route::post('/formulation-calculations', [FormulationCalculationController::class, 'store'])
        ->name('formulation-calculations.store');

    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');
    Route::post('/reports', [ReportController::class, 'store'])
        ->name('reports.store');
    Route::get('/reports/{report}/download', [ReportController::class, 'download'])
        ->name('reports.download');
});
