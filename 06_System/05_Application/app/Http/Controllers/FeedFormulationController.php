<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedFormulationRequest;
use App\Models\FeedFormulation;
use App\Services\FeedFormulationService;

class FeedFormulationController extends Controller
{
    public function index()
    {
        $formulations = FeedFormulation::with('items')
            ->orderBy('formulation_name')
            ->orderByDesc('version')
            ->get();

        return view('formulations.index', compact('formulations'));
    }

    public function store(StoreFeedFormulationRequest $request, FeedFormulationService $service)
    {
        $service->create([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('formulations.index')
            ->with('success', 'Formula pakan berhasil ditambahkan.');
    }

    public function storeNewVersion(
        StoreFeedFormulationRequest $request,
        FeedFormulation $feedFormulation,
        FeedFormulationService $service
    ) {
        $service->createNewVersion($feedFormulation, [
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('formulations.index')
            ->with('success', 'Versi formula baru berhasil dibuat.');
    }
}