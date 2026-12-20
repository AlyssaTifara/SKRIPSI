<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFormulationCalculationRequest;
use App\Models\FormulationCalculation;
use App\Services\FormulationCalculationService;

class FormulationCalculationController extends Controller
{
    public function index()
    {
        $calculations = FormulationCalculation::with(['formulation', 'items', 'creator'])
            ->latest('calculated_at')
            ->get();

        return view('formulation-calculations.index', compact('calculations'));
    }

    public function store(
        StoreFormulationCalculationRequest $request,
        FormulationCalculationService $service
    ) {
        $service->calculate([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('formulation-calculations.index')
            ->with('success', 'Perhitungan formulasi berhasil disimpan.');
    }
}