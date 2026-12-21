<?php

namespace App\Http\Controllers;

use App\Models\ActualHarvestRecord;
use App\Models\CapacityCalculation;
use App\Models\FeedCalculation;
use App\Models\HarvestAllocation;
use App\Models\PlantingCycle;
use App\Models\Plot;
use App\Models\PopulationUpdate;
use App\Models\PredictionRun;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // Ringkasan lahan
        $totalPlots = Plot::count();
        $totalArea = (float) Plot::sum('area_m2');

        // Siklus tanam
        $activeCycles = PlantingCycle::where('status', 'ongoing')->count();

        $recentCycles = PlantingCycle::with('plot')
            ->latest('planted_at')
            ->limit(5)
            ->get();

        // Panen aktual
        $totalHarvest = (float) ActualHarvestRecord::sum('harvest_weight_kg');

        $recentHarvests = ActualHarvestRecord::with([
            'plantingCycle.plot',
            'allocation',
        ])
            ->latest('harvest_date')
            ->limit(5)
            ->get();

        // Jagung yang dialokasikan untuk pakan
        $allocatedMaize = (float) HarvestAllocation::sum('feed_kg');

        // Populasi ayam terbaru
        $latestPopulation = PopulationUpdate::latest('effective_at')->first();

        // Prediksi terbaru
        $latestPrediction = PredictionRun::with([
            'plantingCycle.plot',
            'modelVersion',
            'productionEstimate',
        ])
            ->latest('predicted_at')
            ->first();

        // Kalkulasi kebutuhan pakan terbaru
        $latestFeedCalculation = FeedCalculation::latest('calculated_at')
            ->first();

        // Estimasi kapasitas ayam terbaru
        $latestCapacity = CapacityCalculation::latest('calculated_at')
            ->first();

        // Data grafik panen aktual per siklus tanam
        $harvestChart = ActualHarvestRecord::query()
            ->join(
                'planting_cycles',
                'actual_harvest_records.planting_cycle_id',
                '=',
                'planting_cycles.id'
            )
            ->join(
                'plots',
                'planting_cycles.plot_id',
                '=',
                'plots.id'
            )
            ->selectRaw("
                planting_cycles.id AS cycle_id,
                CONCAT(
                    plots.plot_code,
                    ' - Siklus ',
                    planting_cycles.cycle_number
                ) AS label,
                SUM(actual_harvest_records.harvest_weight_kg) AS total_kg
            ")
            ->groupBy(
                'planting_cycles.id',
                'plots.plot_code',
                'planting_cycles.cycle_number'
            )
            ->orderBy('planting_cycles.id')
            ->get();

        // Kirim seluruh data ke dashboard
        return view('dashboard.index', compact(
            'totalPlots',
            'totalArea',
            'activeCycles',
            'totalHarvest',
            'latestPopulation',
            'latestPrediction',
            'allocatedMaize',
            'latestFeedCalculation',
            'latestCapacity',
            'recentCycles',
            'recentHarvests',
            'harvestChart'
        ));
    }
}
