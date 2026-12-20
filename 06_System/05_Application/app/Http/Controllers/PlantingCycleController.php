<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlantingCycleRequest;
use App\Http\Requests\CompletePlantingCycleRequest;
use App\Models\PlantingCycle;
use App\Models\Plot;
use App\Services\PlantingCycleService;

class PlantingCycleController extends Controller
{
    public function index()
    {
        $cycles = PlantingCycle::with('plot')
            ->latest('planted_at')
            ->paginate(10);

        $plots = Plot::orderBy('plot_code')->get();

        return view('planting-cycles.index', compact('cycles', 'plots'));
    }

    public function store(StorePlantingCycleRequest $request, PlantingCycleService $service)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();

        $service->create($data);

        return redirect()->route('planting-cycles.index')
            ->with('success', 'Siklus tanam berhasil dibuat.');
    }

    public function complete(
        CompletePlantingCycleRequest $request,
        PlantingCycle $plantingCycle,
        PlantingCycleService $service
    ) {
        $service->complete($plantingCycle, $request->validated()['harvested_at']);

        return back()->with('success', 'Siklus tanam berhasil diselesaikan.');
    }

    public function cancel(PlantingCycle $plantingCycle, PlantingCycleService $service)
    {
        $service->cancel($plantingCycle);

        return back()->with('success', 'Siklus tanam berhasil dibatalkan.');
    }
}