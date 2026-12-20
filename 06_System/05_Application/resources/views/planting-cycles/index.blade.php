@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="mb-1">Siklus Tanam</h3>
            <p class="text-muted mb-0">Kelola periode penanaman pada setiap plot.</p>
        </div>
    </div>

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
                            @error('plot_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="cultivation_system" class="form-label">Sistem Budidaya</label>
                            <input type="text" name="cultivation_system" id="cultivation_system"
                                class="form-control @error('cultivation_system') is-invalid @enderror"
                                value="{{ old('cultivation_system') }}"
                                maxlength="50" placeholder="Contoh: Monokultur" required>
                            @error('cultivation_system') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="planted_at" class="form-label">Tanggal Tanam</label>
                            <input type="date" name="planted_at" id="planted_at"
                                class="form-control @error('planted_at') is-invalid @enderror"
                                value="{{ old('planted_at') }}" required>
                            @error('planted_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="col-md-6">
                            <label for="expected_harvest_at" class="form-label">Perkiraan Tanggal Panen</label>
                            <input type="date" name="expected_harvest_at" id="expected_harvest_at"
                                class="form-control @error('expected_harvest_at') is-invalid @enderror"
                                value="{{ old('expected_harvest_at') }}">
                            @error('expected_harvest_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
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
                            <th>Sistem Budidaya</th>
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
                                <td>{{ $cycle->cultivation_system }}</td>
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

                                            <button type="button"
                                                class="btn btn-sm btn-outline-danger w-100"
                                                data-bs-toggle="modal"
                                                data-bs-target="#cancelCycleModal"
                                                data-action="{{ route('planting-cycles.cancel', $cycle) }}"
                                                data-cycle="{{ $cycle->plot->plot_code ?? '-' }} - Siklus {{ $cycle->cycle_number }}">
                                                Batalkan
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-muted">Tidak ada aksi</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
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

<div class="modal fade" id="cancelCycleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Batalkan Siklus Tanam?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"
                    aria-label="Tutup"></button>
            </div>

            <div class="modal-body">
                <p class="mb-2">Apakah Anda yakin ingin membatalkan siklus ini?</p>
                <div class="alert alert-warning mb-0">
                    <strong id="cancelCycleName"></strong>
                    <div class="small mt-1">
                        Siklus yang dibatalkan tidak dapat dilanjutkan kembali.
                    </div>
                </div>
            </div>

            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light border"
                    data-bs-dismiss="modal">Kembali</button>

                <form id="cancelCycleForm" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-danger">
                        Ya, Batalkan
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('cancelCycleModal');

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;

            document.getElementById('cancelCycleForm').action =
                button.getAttribute('data-action');

            document.getElementById('cancelCycleName').textContent =
                button.getAttribute('data-cycle');
        });
    });
</script>
@endsection