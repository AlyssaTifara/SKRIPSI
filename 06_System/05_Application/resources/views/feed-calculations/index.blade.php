
@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3 class="mb-4">Perhitungan Kebutuhan Pakan</h3>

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

    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">
            Form Perhitungan
        </div>
        <div class="card-body">
            <form action="{{ route('feed-calculations.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Data Populasi Ayam</label>
                        <select name="population_update_id" class="form-select" required>
                            <option value="">Pilih data populasi</option>
                            @foreach($populationUpdates as $population)
                                <option value="{{ $population->id }}"
                                    @selected(old('population_update_id') == $population->id)>
                                    {{ number_format($population->population, 0, ',', '.') }}
                                    ekor — {{ $population->effective_at->format('d/m/Y H:i') }}
                                </option>
                            @endforeach
                        </select>

                        @if($populationUpdates->isEmpty())
                            <small class="text-danger">
                                Belum ada data populasi yang berlaku. Catat populasi terlebih dahulu.
                            </small>
                        @endif
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Konsumsi Pakan per Ekor (gram/hari)</label>
                        <input
                            type="number"
                            name="feed_per_bird_g"
                            class="form-control"
                            min="0.001"
                            step="0.001"
                            value="{{ old('feed_per_bird_g', 200) }}"
                            required
                        >
                        <small class="text-muted">
                            Nilai awal 200 gram sesuai asumsi perancangan.
                        </small>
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
                    <button
                        type="submit"
                        class="btn btn-success"
                        @disabled($populationUpdates->isEmpty())
                    >
                        Hitung dan Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header fw-semibold">
            Riwayat Perhitungan Kebutuhan Pakan
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>No.</th>
                            <th>Tanggal Perhitungan</th>
                            <th>Populasi</th>
                            <th>Pakan/Ekor/Hari</th>
                            <th>Jagung</th>
                            <th>Periode</th>
                            <th>Total Pakan</th>
                            <th>Kebutuhan Jagung</th>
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
                                    {{ number_format($calculation->population_snapshot, 0, ',', '.') }} ekor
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

                                <td>
                                    {{ number_format($calculation->total_feed_kg, 0, ',', '.') }} kg
                                </td>

                                <td class="fw-semibold">
                                    {{ number_format($calculation->maize_requirement_kg, 0, ',', '.') }} kg
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    Belum ada riwayat perhitungan kebutuhan pakan.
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
