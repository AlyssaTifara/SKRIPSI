@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h3 class="mb-1">Siklus Tanam</h3>
        <p class="text-muted mb-0">Kelola periode penanaman pada setiap plot.</p>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Periksa kembali data:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Tambah Siklus Tanam</strong>
        </div>
        <div class="card-body">
            @if ($plots->isEmpty())
                <div class="alert alert-warning mb-0">
                    Belum ada plot. Tambahkan data plot terlebih dahulu.
                </div>
            @else
                <form action="{{ route('planting-cycles.store') }}" method="POST">
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="plot_id" class="form-label">Plot</label>
                            <select name="plot_id" id="plot_id"
                                class="form-select @error('plot_id') is-invalid @enderror" required>
                                <option value="">Pilih plot</option>
                                @foreach ($plots as $plot)
                                    <option value="{{ $plot->id }}"
                                        @selected(old('plot_id') == $plot->id)>
                                        {{ $plot->plot_code }} ({{ $plot->area_m2 }} m²)
                                    </option>
                                @endforeach
                            </select>
                            @error('plot_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="planted_at" class="form-label">Tanggal Tanam</label>
                            <input type="date" name="planted_at" id="planted_at"
                                class="form-control @error('planted_at') is-invalid @enderror"
                                value="{{ old('planted_at') }}" required>
                            @error('planted_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="expected_harvest_at" class="form-label">
                                Perkiraan Tanggal Panen
                            </label>
                            <input type="date" name="expected_harvest_at" id="expected_harvest_at"
                                class="form-control @error('expected_harvest_at') is-invalid @enderror"
                                value="{{ old('expected_harvest_at') }}">
                            @error('expected_harvest_at')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Opsional.</div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="submit" class="btn btn-success">Simpan Siklus</button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <strong>Riwayat Siklus Tanam</strong>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Plot</th>
                            <th>Siklus</th>
                            <th>Tanggal Tanam</th>
                            <th>Perkiraan Panen</th>
                            <th>Panen Aktual</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cycles as $cycle)
                            <tr>
                                <td>{{ $cycle->plot->plot_code ?? '-' }}</td>
                                <td>{{ $cycle->cycle_number }}</td>
                                <td>{{ $cycle->planted_at }}</td>
                                <td>{{ $cycle->expected_harvest_at ?? '-' }}</td>
                                <td>{{ $cycle->harvested_at ?? '-' }}</td>
                                <td>
                                    @if ($cycle->status === 'ongoing')
                                        <span class="badge bg-success">Ongoing</span>
                                    @elseif ($cycle->status === 'completed')
                                        <span class="badge bg-primary">Completed</span>
                                    @else
                                        <span class="badge bg-secondary">Cancelled</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($cycle->status === 'ongoing')
                                        <div class="d-flex flex-column gap-2">
                                            <form action="{{ route('planting-cycles.complete', $cycle) }}"
                                                method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="date" name="harvested_at"
                                                    class="form-control form-control-sm mb-1"
                                                    min="{{ $cycle->planted_at }}" required>
                                                <button type="submit" class="btn btn-sm btn-primary w-100">
                                                    Selesaikan
                                                </button>
                                            </form>

                                            <form action="{{ route('planting-cycles.cancel', $cycle) }}"
                                                method="POST"
                                                onsubmit="return confirm('Batalkan siklus tanam ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="btn btn-sm btn-outline-danger w-100">
                                                    Batalkan
                                                </button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-muted">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    Belum ada data siklus tanam.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $cycles->links() }}
        </div>
    </div>
</div>
@endsection