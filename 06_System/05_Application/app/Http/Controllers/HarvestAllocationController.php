<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHarvestAllocationRequest;
use App\Models\ActualHarvestRecord;
use App\Services\HarvestAllocationService;

class HarvestAllocationController extends Controller
{
    public function store(
        StoreHarvestAllocationRequest $request,
        ActualHarvestRecord $harvestRecord,
        HarvestAllocationService $service
    ) {
        $data = $request->validated();

        $service->allocate(
            $harvestRecord,
            $data['feed_kg'],
            $data['other_kg'],
            auth()->id()
        );

        return back()->with('success', 'Alokasi hasil panen berhasil disimpan.');
    }
}
