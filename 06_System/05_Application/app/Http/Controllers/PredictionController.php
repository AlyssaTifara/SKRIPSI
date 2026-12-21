<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePredictionRequest;
use App\Models\ModelVersion;
use App\Models\PlantingCycle;
use App\Models\PredictionRun;
use App\Services\PredictionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PredictionController extends Controller
{
    public function index()
    {
        $predictions = PredictionRun::with([
            'plantingCycle.plot',
            'modelVersion',
            'productionEstimate',
        ])->latest('predicted_at')->paginate(10);

        $cycles = PlantingCycle::with('plot')
            ->where('status', 'ongoing')
            ->orderByDesc('planted_at')
            ->get();

        $modelVersions = ModelVersion::orderBy('version_name')->get();

        return view('predictions.index', compact(
            'predictions',
            'cycles',
            'modelVersions'
        ));
    }

    public function storeModelVersion(Request $request)
    {
        $data = $request->validate([
            'version_name' => [
                'required',
                'string',
                'max:50',
                'unique:model_versions,version_name',
            ],
            'model_file' => ['nullable', 'string', 'max:255'],
        ]);

        ModelVersion::create($data);

        return back()->with('success', 'Versi model berhasil didaftarkan.');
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