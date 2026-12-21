<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedFormulationRequest;
use App\Models\FeedFormulation;
use App\Services\FeedFormulationService;
use Illuminate\View\View;

class FeedFormulationController extends Controller
{
    public function index(): View
    {
        $formulations = FeedFormulation::with([
            'items' => function ($query) {
                $query->orderByDesc('percentage')
                    ->orderBy('ingredient_name');
            }
        ])
            ->whereRaw('version = (
                SELECT MAX(ff.version)
                FROM feed_formulations AS ff
                WHERE ff.formulation_name = feed_formulations.formulation_name
            )')
            ->orderBy('formulation_name')
            ->get();

        return view('formulations.index', compact('formulations'));
    }

    public function store(
        StoreFeedFormulationRequest $request,
        FeedFormulationService $service
    ) {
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
