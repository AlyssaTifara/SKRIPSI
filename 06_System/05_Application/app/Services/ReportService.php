<?php

namespace App\Services;

use App\Models\ActualHarvestRecord;
use App\Models\CapacityCalculation;
use App\Models\FeedCalculation;
use App\Models\FormulationCalculation;
use App\Models\PlantingCycle;
use App\Models\Plot;
use App\Models\PopulationUpdate;
use App\Models\PredictionRun;
use App\Models\Report;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ReportService
{
    public function generate(array $data, int $createdBy): Report
    {
        $start = Carbon::parse($data['period_start'])->startOfDay();
        $end = Carbon::parse($data['period_end'])->endOfDay();

        $plots = Plot::with('landCharacteristic')
            ->orderBy('plot_code')
            ->get();

        $cycles = PlantingCycle::with('plot')
            ->whereBetween('planted_at', [$start, $end])
            ->orderBy('planted_at')
            ->get();

        $predictions = PredictionRun::with([
            'plantingCycle.plot',
            'modelVersion',
            'productionEstimate',
            'creator',
        ])
            ->whereBetween('predicted_at', [$start, $end])
            ->latest('predicted_at')
            ->get();

        $harvests = ActualHarvestRecord::with([
            'plantingCycle.plot',
            'allocation',
            'recorder',
        ])
            ->whereBetween('harvest_date', [$start, $end])
            ->latest('harvest_date')
            ->get();

        $populationUpdates = PopulationUpdate::with('recorder')
            ->whereBetween('effective_at', [$start, $end])
            ->latest('effective_at')
            ->get();

        $feedCalculations = FeedCalculation::with([
            'populationUpdate',
            'creator',
        ])
            ->whereBetween('calculated_at', [$start, $end])
            ->latest('calculated_at')
            ->get();

        $capacityCalculations = CapacityCalculation::with('creator')
            ->whereBetween('calculated_at', [$start, $end])
            ->latest('calculated_at')
            ->get();

        $formulationCalculations = FormulationCalculation::with([
            'formulation',
            'items',
            'creator',
        ])
            ->whereBetween('calculated_at', [$start, $end])
            ->latest('calculated_at')
            ->get();

        $totalArea = (float) $plots->sum('area_m2');

        $estimatedProduction = (float) $predictions->sum(
            fn ($prediction) =>
                $prediction->productionEstimate?->estimated_production_kg ?? 0
        );

        $totalHarvest = (float) $harvests->sum('harvest_weight_kg');

        $allocatedFeedMaize = (float) $harvests->sum(
            fn ($harvest) => $harvest->allocation?->feed_kg ?? 0
        );

        $allocatedOther = (float) $harvests->sum(
            fn ($harvest) => $harvest->allocation?->other_kg ?? 0
        );

        $unallocatedHarvest = (float) $harvests->sum(
            fn ($harvest) => $harvest->allocation?->unallocated_kg ?? 0
        );

        $totalMaizeRequirement = (float) $feedCalculations->sum(
            'maize_requirement_kg'
        );

        $latestCapacity = $capacityCalculations->first();

        $generatedBy = User::findOrFail($createdBy);

        $reportNumber = 'ASA-' . now()->format('Ymd') . '-'
            . Str::upper(Str::random(6));

        $reportData = [
            'reportNumber' => $reportNumber,
            'periodStart' => $start,
            'periodEnd' => $end,
            'generatedAt' => now(),
            'generatedBy' => $generatedBy,

            'plots' => $plots,
            'cycles' => $cycles,
            'predictions' => $predictions,
            'harvests' => $harvests,
            'populationUpdates' => $populationUpdates,
            'feedCalculations' => $feedCalculations,
            'capacityCalculations' => $capacityCalculations,
            'formulationCalculations' => $formulationCalculations,

            'totalArea' => $totalArea,
            'estimatedProduction' => $estimatedProduction,
            'totalHarvest' => $totalHarvest,
            'allocatedFeedMaize' => $allocatedFeedMaize,
            'allocatedOther' => $allocatedOther,
            'unallocatedHarvest' => $unallocatedHarvest,
            'totalMaizeRequirement' => $totalMaizeRequirement,
            'latestCapacity' => $latestCapacity,
        ];

        $pdf = Pdf::loadView('reports.pdf', $reportData)
            ->setPaper('a4', 'portrait');

        $filePath = 'reports/' . now()->format('Y') . '/'
            . $reportNumber . '.pdf';

        try {
            return DB::transaction(function () use (
                $createdBy,
                $reportNumber,
                $start,
                $end,
                $filePath,
                $pdf
            ) {
                $stored = Storage::disk('public')->put(
                    $filePath,
                    $pdf->output()
                );

                if (! $stored) {
                    throw new RuntimeException(
                        'File PDF gagal disimpan.'
                    );
                }

                return Report::create([
                    'created_by' => $createdBy,
                    'report_number' => $reportNumber,
                    'report_type' => 'periodic',
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                    'file_path' => $filePath,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($filePath);

            throw $exception;
        }
    }
}
