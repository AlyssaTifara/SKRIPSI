<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePredictionRequest;
use App\Models\PredictionRun;
use App\Services\PredictionService;

class PredictionController extends Controller
{
    public function index()
    {
        $predictions = PredictionRun::with([
            'plantingCycle.plot',
            'modelVersion',
            'productionEstimate',
        ])->latest('predicted_at')->paginate(10);

        return view('predictions.index', compact('predictions'));
    }

    public function store(
        StorePredictionRequest $request,
        PredictionService $service
    ) {
        $data = $request->validated();
        $data['created_by'] = auth()->id();

        $service->record($data);

        return back()->with('success', 'Hasil prediksi berhasil disimpan.');
    }
}
