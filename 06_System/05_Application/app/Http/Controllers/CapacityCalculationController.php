<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCapacityCalculationRequest;
use App\Models\CapacityCalculation;
use App\Models\HarvestAllocation;
use App\Services\CapacityCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CapacityCalculationController extends Controller
{
    public function index(): View
    {
        $calculations = CapacityCalculation::with('creator')
            ->latest('calculated_at')
            ->paginate(10);

        $allocations = HarvestAllocation::query()
            ->where('feed_kg', '>', 0)
            ->whereHas('harvestRecord')
            ->get();

        $availableMaizeKg = (float) $allocations->sum('feed_kg');
        $allocationCount = $allocations->count();

        return view('capacity-calculations.index', compact(
            'calculations',
            'availableMaizeKg',
            'allocationCount'
        ));
    }

    public function store(
        StoreCapacityCalculationRequest $request,
        CapacityCalculationService $service
    ): RedirectResponse {
        $service->calculate([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Estimasi kapasitas ayam berhasil disimpan.');
    }
}