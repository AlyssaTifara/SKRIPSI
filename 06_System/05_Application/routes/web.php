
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

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('plots.index')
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

    Route::get('/plots', [PlotController::class, 'index'])->name('plots.index');
    Route::post('/plots', [PlotController::class, 'store'])->name('plots.store');
    Route::put('/plots/{plot}', [PlotController::class, 'update'])->name('plots.update');

    Route::get('/planting-cycles', [PlantingCycleController::class, 'index'])->name('planting-cycles.index');
    Route::post('/planting-cycles', [PlantingCycleController::class, 'store'])->name('planting-cycles.store');
    Route::patch('/planting-cycles/{plantingCycle}/complete', [PlantingCycleController::class, 'complete'])->name('planting-cycles.complete');
    Route::patch('/planting-cycles/{plantingCycle}/cancel', [PlantingCycleController::class, 'cancel'])->name('planting-cycles.cancel');

    Route::get('/predictions', [PredictionController::class, 'index'])->name('predictions.index');
    Route::post('/predictions', [PredictionController::class, 'store'])->name('predictions.store');

    Route::get('/harvests', [ActualHarvestController::class, 'index'])->name('harvests.index');
    Route::post('/harvests', [ActualHarvestController::class, 'store'])->name('harvests.store');
    Route::post('/harvests/{harvestRecord}/allocation', [HarvestAllocationController::class, 'store'])->name('harvests.allocation.store');

    Route::get('/feed-calculations', [FeedCalculationController::class, 'index'])->name('feed-calculations.index');
    Route::post('/feed-calculations', [FeedCalculationController::class, 'store'])->name('feed-calculations.store');

    Route::get('/capacity-calculations', [CapacityCalculationController::class, 'index'])->name('capacity-calculations.index');
    Route::post('/capacity-calculations', [CapacityCalculationController::class, 'store'])->name('capacity-calculations.store');

    Route::get('/formulations', [FeedFormulationController::class, 'index'])->name('formulations.index');
    Route::post('/formulations', [FeedFormulationController::class, 'store'])->name('formulations.store');
    Route::post('/formulations/{feedFormulation}/versions', [FeedFormulationController::class, 'storeNewVersion'])->name('formulations.versions.store');

    Route::get('/formulation-calculations', [FormulationCalculationController::class, 'index'])->name('formulation-calculations.index');
    Route::post('/formulation-calculations', [FormulationCalculationController::class, 'store'])->name('formulation-calculations.store');
});
