<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePopulationUpdateRequest;
use App\Models\PopulationUpdate;
use App\Services\PopulationUpdateService;

class PopulationUpdateController extends Controller
{
    public function index()
    {
        $updates = PopulationUpdate::with('recorder')
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->paginate(10);

        $currentUpdate = PopulationUpdate::query()
            ->where('effective_at', '<=', now('Asia/Jakarta'))
            ->orderByDesc('effective_at')
            ->orderByDesc('id')
            ->first();

        $currentPopulation = $currentUpdate?->population;
        $currentUpdateId = $currentUpdate?->id;

        return view('population-updates.index', compact(
            'updates',
            'currentPopulation',
            'currentUpdateId'
        ));
    }

    public function store(
        StorePopulationUpdateRequest $request,
        PopulationUpdateService $service
    ) {
        $data = $request->validated();

        // Input datetime-local dianggap sebagai WIB.
        $data['effective_at'] = \Carbon\Carbon::createFromFormat(
            'Y-m-d\TH:i',
            $data['effective_at'],
            'Asia/Jakarta'
        )->utc();

        $data['recorded_by'] = auth()->id();

        $service->create($data);

        return back()->with(
            'success',
            'Catatan populasi berhasil disimpan.'
        );
    }
}