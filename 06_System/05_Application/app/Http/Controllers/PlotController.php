<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePlotRequest;
use App\Http\Requests\UpdatePlotRequest;
use App\Models\Plot;
use App\Services\PlotService;

class PlotController extends Controller
{
    public function index()
    {
        $plots = Plot::with('landCharacteristic')
            ->orderBy('plot_code')
            ->paginate(10);

        return view('plots.index', compact('plots'));
    }

    public function store(StorePlotRequest $request, PlotService $service)
    {
        $service->create($request->validated());

        return redirect()
            ->route('plots.index')
            ->with('success', 'Plot berhasil ditambahkan.');
    }

    public function update(
        UpdatePlotRequest $request,
        Plot $plot,
        PlotService $service
    ) {
        $service->update($plot, $request->validated());

        return redirect()
            ->route('plots.index')
            ->with('success', 'Data plot berhasil diperbarui.');
    }
}
