@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3 class="mb-4">Prediksi Produktivitas Jagung</h3>

    <div class="alert alert-info">
        Modul ini mencatat hasil prediksi produktivitas dari model.
        Perhitungan produksi dilakukan berdasarkan luas lahan.
        Input produktivitas saat ini masih manual, belum menjalankan inferensi ML.
    </div>

    <div class="card mb-4">
        <div class="card-header">Registrasi Versi Model</div>
        <div class="card-body">
            <form action="{{ route('model-versions.store') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Nama Versi Model</label>
                    <input type="text" name="version_name" class="form-control"
                           value="{{ old('version_name') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Lokasi File Model (opsional)</label>
                    <input type="text" name="model_file" class="form-control">
                </div>
                <button class="btn btn-success">Simpan Versi Model</button>
            </form>
        </div>
    </div>

    @if($cycles->isNotEmpty() && $modelVersions->isNotEmpty())
    <div class="card mb-4">
        <div class="card-header">Input Hasil Prediksi</div>
        <div class="card-body">
            <form action="{{ route('predictions.store') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Siklus Tanam</label>
                    <select name="planting_cycle_id" class="form-select" required>
                        <option value="">Pilih siklus</option>
                        @foreach($cycles as $cycle)
                            <option value="{{ $cycle->id }}">
                                {{ $cycle->plot->plot_code }} -
                                Siklus {{ $cycle->cycle_number }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Versi Model</label>
                    <select name="model_version_id" class="form-select" required>
                        <option value="">Pilih versi model</option>
                        @foreach($modelVersions as $version)
                            <option value="{{ $version->id }}">
                                {{ $version->version_name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Prediksi Produktivitas (Mg/ha)</label>
                    <input type="number" name="predicted_yield" class="form-control"
                           step="0.0001" min="0" required>
                </div>

                <h5 class="mt-4">Snapshot Variabel Model</h5>
                <p class="text-muted small">Masukkan nilai variabel yang digunakan saat menghasilkan prediksi.</p>

                @foreach([
                    'Elev' => 'Elev',
                    'Slope' => 'Slope',
                    'Clay' => 'Clay',
                    'CEC' => 'CEC',
                    'SOM' => 'SOM',
                    'PH' => 'PH',
                    'rain_pre60d' => 'Rain Pre-60d',
                    'srad_mean_pre60d' => 'Solar Radiation Mean Pre-60d',
                    'tmax_mean_pre60d' => 'Tmax Mean Pre-60d',
                    'tmin_mean_pre60d' => 'Tmin Mean Pre-60d',
                    'vp_mean_pre60d' => 'Vapor Pressure Mean Pre-60d',
                    'System' => 'System'
                ] as $key => $label)
                    <div class="mb-3">
                        <label class="form-label">{{ $label }}</label>
                        <input type="text" name="input_snapshot[{{ $key }}]"
                               class="form-control">
                    </div>
                @endforeach

                <button class="btn btn-primary">Simpan Hasil Prediksi</button>
            </form>
        </div>
    </div>
    @else
        <div class="alert alert-warning">
            Buat siklus tanam berstatus ongoing dan daftarkan versi model
            terlebih dahulu untuk membuka formulir prediksi.
        </div>
    @endif

    <div class="card">
        <div class="card-header">Riwayat Prediksi</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Plot</th>
                        <th>Siklus</th>
                        <th>Versi Model</th>
                        <th>Produktivitas (Mg/ha)</th>
                        <th>Luas (m²)</th>
                        <th>Estimasi Produksi (kg)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($predictions as $prediction)
                        <tr>
                            <td>{{ $prediction->predicted_at?->format('d/m/Y H:i') }}</td>
                            <td>{{ $prediction->plantingCycle->plot->plot_code }}</td>
                            <td>{{ $prediction->plantingCycle->cycle_number }}</td>
                            <td>{{ $prediction->modelVersion->version_name }}</td>
                            <td>{{ $prediction->predicted_yield }}</td>
                            <td>{{ $prediction->productionEstimate?->area_m2 }}</td>
                            <td>{{ $prediction->productionEstimate?->estimated_production_kg }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">Belum ada riwayat prediksi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            {{ $predictions->links() }}
        </div>
    </div>
</div>
@endsection
