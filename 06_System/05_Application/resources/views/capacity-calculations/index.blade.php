@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3 class="mb-4">Estimasi Kapasitas Ayam Petelur</h3>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali input:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted mb-2">Stok Jagung untuk Pakan</div>
                    <h3 class="fw-bold mb-1">
                        {{ number_format($availableMaizeKg, 1, ',', '.') }} kg
                    </h3>
                    <small class="text-muted">
                        Akumulasi alokasi dari {{ $allocationCount }} catatan panen.
                    </small>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted mb-2">Sumber Stok</div>
                    <h5 class="fw-semibold mb-1">Alokasi Panen Aktual</h5>
                    <small class="text-muted">
                        Hanya bagian panen yang dialokasikan untuk pakan yang dihitung.
                    </small>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">
            Parameter Estimasi Kapasitas
        </div>

        <div class="card-body">
            <form action="{{ route('capacity-calculations.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Konsumsi Pakan per Ekor (gram/hari)</label>
                        <input
                            type="number"
                            name="feed_per_bird_g"
                            class="form-control"
                            min="0.001"
                            max="100000"
                            step="0.001"
                            value="{{ old('feed_per_bird_g', 200) }}"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Persentase Jagung dalam Pakan</label>
                        <select name="maize_percentage" class="form-select" required>
                            <option value="">Pilih formulasi</option>
                            @foreach([36, 42, 60] as $percentage)
                                <option value="{{ $percentage }}"
                                    @selected(old('maize_percentage') == $percentage)>
                                    {{ $percentage }}%
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Periode Kebutuhan (hari)</label>
                        <input
                            type="number"
                            name="period_days"
                            class="form-control"
                            min="1"
                            max="36500"
                            value="{{ old('period_days') }}"
                            required
                        >
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-success">
                        Hitung dan Simpan Estimasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-semibold">
            Riwayat Estimasi Kapasitas
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Tanggal Perhitungan</th>
                            <th>Stok Jagung</th>
                            <th>Pakan/Ekor/Hari</th>
                            <th>Jagung</th>
                            <th>Periode</th>
                            <th>Estimasi Kapasitas</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse($calculations as $index => $calculation)
                            <tr>
                                <td>{{ $calculations->firstItem() + $index }}</td>

                                <td>
                                    {{ $calculation->calculated_at->format('d/m/Y H:i') }}
                                </td>

                                <td>
                                    {{ number_format($calculation->available_maize_kg, 1, ',', '.') }} kg
                                </td>

                                <td>
                                    {{ number_format($calculation->feed_per_bird_g, 0, ',', '.') }} g
                                </td>

                                <td>
                                    {{ number_format($calculation->maize_percentage, 0, ',', '.') }}%
                                </td>

                                <td>
                                    {{ number_format($calculation->period_days, 0, ',', '.') }} hari
                                </td>

                                <td class="fw-semibold">
                                    {{ number_format($calculation->estimated_capacity, 0, ',', '.') }} ekor
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada riwayat estimasi kapasitas ayam.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $calculations->links() }}
        </div>
    </div>
</div>
@endsection