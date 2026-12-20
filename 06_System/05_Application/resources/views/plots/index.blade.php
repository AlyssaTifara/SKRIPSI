@extends('layouts.app')

@section('title', 'Data Lahan - ASA Smart Farming')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold mb-1">Data Lahan</h3>
        <p class="text-muted mb-0">Pengelolaan lahan pertanian komunitas ASA.</p>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Tambah Data Lahan</h5>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('plots.store') }}">
            @csrf

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Kode Lahan</label>
                    <input type="text" name="plot_code"
                           class="form-control @error('plot_code') is-invalid @enderror"
                           value="{{ old('plot_code') }}" required>
                    @error('plot_code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Panjang (meter)</label>
                    <input type="number" name="length_m" step="0.01" min="0.01"
                           class="form-control @error('length_m') is-invalid @enderror"
                           value="{{ old('length_m') }}" required>
                    @error('length_m')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label">Lebar (meter)</label>
                    <input type="number" name="width_m" step="0.01" min="0.01"
                           class="form-control @error('width_m') is-invalid @enderror"
                           value="{{ old('width_m') }}" required>
                    @error('width_m')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-success mt-3">
                Simpan Lahan
            </button>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3">
        <h5 class="mb-0">Daftar Lahan</h5>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>No.</th>
                        <th>Kode Lahan</th>
                        <th>Panjang</th>
                        <th>Lebar</th>
                        <th>Luas</th>
                        <th>Karakteristik</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plots as $plot)
                        <tr>
                            <td>{{ $plots->firstItem() + $loop->index }}</td>
                            <td class="fw-semibold">{{ $plot->plot_code }}</td>
                            <td>{{ number_format($plot->length_m, 2) }} m</td>
                            <td>{{ number_format($plot->width_m, 2) }} m</td>
                            <td>{{ number_format($plot->area_m2, 2) }} m²</td>
                            <td>
                                @if ($plot->landCharacteristic)
                                    <span class="badge text-bg-success">Tersedia</span>
                                @else
                                    <span class="badge text-bg-secondary">Belum diisi</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                Belum ada data lahan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $plots->links() }}
    </div>
</div>
@endsection