<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormulationCalculationRequest;
use App\Models\FeedFormulation;
use App\Models\FormulationCalculation;
use App\Services\FormulationCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FormulationCalculationController extends Controller
{
    public function index(): View
    {
        // Tampilkan hanya versi formulasi terbaru pada dropdown
        $formulations = FeedFormulation::with('items')
            ->whereRaw('version = (
                SELECT MAX(ff.version)
                FROM feed_formulations AS ff
                WHERE ff.formulation_name = feed_formulations.formulation_name
            )')
            ->orderBy('formulation_name')
            ->get();

        // Riwayat seluruh kalkulasi formulasi pakan
        $calculations = FormulationCalculation::with([
            'formulation',
            'items',
            'creator',
        ])
            ->latest('calculated_at')
            ->get();

        return view('formulation-calculations.index', compact(
            'formulations',
            'calculations'
        ));
    }

    public function store(
        StoreFormulationCalculationRequest $request,
        FormulationCalculationService $service
    ): RedirectResponse {
        $service->calculate(
            $request->validated() + [
                'created_by' => auth()->id(),
            ]
        );

        return redirect()
            ->route('formulation-calculations.index')
            ->with('success', 'Kalkulasi formulasi pakan berhasil disimpan.');
    }
}
