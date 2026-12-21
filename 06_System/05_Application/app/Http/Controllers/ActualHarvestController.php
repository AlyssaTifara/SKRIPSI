<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreActualHarvestRequest;
use App\Models\ActualHarvestRecord;
use App\Models\PlantingCycle;
use App\Services\ActualHarvestService;

class ActualHarvestController extends Controller
{
    public function index()
    {
        $harvests = ActualHarvestRecord::with([
            'plantingCycle.plot',
            'allocation',
        ])
            ->latest('harvest_date')
            ->paginate(10);

        $cycles = PlantingCycle::with('plot')
            ->where('status', 'ongoing')
            ->orderByDesc('planted_at')
            ->get();

        return view('harvests.index', compact('harvests', 'cycles'));
    }

    public function store(
        StoreActualHarvestRequest $request,
        ActualHarvestService $service
    ) {
        $data = $request->validated();
        $data['recorded_by'] = auth()->id();

        $service->create($data);

        return back()->with('success', 'Catatan panen berhasil disimpan.');
    }
}
