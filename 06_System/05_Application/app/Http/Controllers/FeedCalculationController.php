<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedCalculationRequest;
use App\Models\FeedCalculation;
use App\Services\FeedCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeedCalculationController extends Controller
{
    public function index(): View
    {
        $calculations = FeedCalculation::with(['populationUpdate', 'creator'])
            ->latest('calculated_at')
            ->paginate(10);

        return view('feed-calculations.index', compact('calculations'));
    }

    public function store(
        StoreFeedCalculationRequest $request,
        FeedCalculationService $service
    ): RedirectResponse {
        $service->calculate([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Perhitungan kebutuhan pakan berhasil disimpan.');
    }
}