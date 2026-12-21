
@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h3 class="mb-4">Pencatatan Panen Aktual</h3>

    @if($errors->any())
        <div class="alert alert-danger">
            <strong>Data belum dapat disimpan:</strong>
            <ul class="mb-0 mt-2">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-header">Form Pencatatan Panen</div>
        <div class="card-body">
            @if($cycles->isNotEmpty())
                <form action="{{ route('harvests.store') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label">Siklus Tanam</label>
                        <select name="planting_cycle_id" class="form-select" required>
                            <option value="">Pilih siklus tanam</option>
                            @foreach($cycles as $cycle)
                                <option value="{{ $cycle->id }}"
                                    @selected(old('planting_cycle_id') == $cycle->id)>
                                    {{ $cycle->plot->plot_code }}
                                    - Siklus {{ $cycle->cycle_number }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Tanggal Panen</label>
                        <input type="date" name="harvest_date"
                               class="form-control"
                               value="{{ old('harvest_date') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Berat Total Panen</label>
                        <div class="input-group">
                            <input type="text" name="harvest_amount"
                                   class="form-control" inputmode="decimal"
                                   placeholder="Masukkan berat panen"
                                   value="{{ old('harvest_amount') }}" required>
                            <select name="harvest_unit" class="form-select"
                                    style="max-width:130px" required>
                                <option value="kg" @selected(old('harvest_unit', 'kg') == 'kg')>Kg</option>
                                <option value="kuintal" @selected(old('harvest_unit') == 'kuintal')>Kuintal</option>
                                <option value="ton" @selected(old('harvest_unit') == 'ton')>Ton</option>
                            </select>
                        </div>
                        <div class="form-text">
                            Sistem otomatis mengonversi berat ke kg.
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan (Opsional)</label>
                        <textarea name="notes" class="form-control"
                                  rows="3">{{ old('notes') }}</textarea>
                    </div>

                    <button class="btn btn-success">Simpan Catatan Panen</button>
                </form>
            @else
                <div class="alert alert-warning mb-0">
                    Belum ada siklus tanam berstatus ongoing.
                    Buat siklus tanam terlebih dahulu.
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">Riwayat Panen dan Alokasi</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Plot / Siklus</th>
                            <th>Panen Aktual</th>
                            <th>Alokasi Pakan (kg)</th>
                            <th>Penggunaan Lain (kg)</th>
                            <th>Belum Dialokasikan (kg)</th>
                            <th>Status</th>
                            <th>Alokasi Hasil Panen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($harvests as $harvest)
                            <tr>
                                <td>{{ $harvest->harvest_date->format('d/m/Y') }}</td>
                                <td>
                                    {{ $harvest->plantingCycle->plot->plot_code }}
                                    <br>
                                    <small>Siklus {{ $harvest->plantingCycle->cycle_number }}</small>
                                </td>
                                <td>
                                    {{ number_format($harvest->harvest_weight_kg, 1, ',', '.') }} kg
                                    @if($harvest->notes)
                                        <br><small class="text-muted">{{ $harvest->notes }}</small>
                                    @endif
                                </td>

                                @if($harvest->allocation)
                                    <td>{{ number_format($harvest->allocation->feed_kg, 1, ',', '.') }}</td>
                                    <td>{{ number_format($harvest->allocation->other_kg, 1, ',', '.') }}</td>
                                    <td>{{ number_format($harvest->allocation->unallocated_kg, 1, ',', '.') }}</td>
                                    <td><span class="badge bg-success">Sudah dialokasikan</span></td>
                                @else
                                    <td>-</td>
                                    <td>-</td>
                                    <td>-</td>
                                    <td><span class="badge bg-warning text-dark">Belum dialokasikan</span></td>
                                @endif

                                <td style="min-width:260px">
                                    <form
                                        action="{{ route('harvests.allocation.store', $harvest) }}"
                                        method="POST">
                                        @csrf

                                        <div class="mb-2">
                                            <label class="form-label small">Untuk Pakan (kg)</label>
                                            <input type="number" name="feed_kg"
                                                   class="form-control form-control-sm"
                                                   min="0" max="{{ $harvest->harvest_weight_kg }}"
                                                   step="0.1" required
                                                   value="{{ $harvest->allocation?->feed_kg ?? '0.0' }}">
                                        </div>

                                        <div class="mb-2">
                                            <label class="form-label small">Penggunaan Lain (kg)</label>
                                            <input type="number" name="other_kg"
                                                   class="form-control form-control-sm"
                                                   min="0" max="{{ $harvest->harvest_weight_kg }}"
                                                   step="0.1" required
                                                   value="{{ $harvest->allocation?->other_kg ?? '0.0' }}">
                                        </div>

                                        <button class="btn btn-sm btn-primary w-100">
                                            {{ $harvest->allocation ? 'Perbarui Alokasi' : 'Simpan Alokasi' }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center">
                                    Belum ada catatan panen.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $harvests->links() }}
        </div>
    </div>
</div>
@endsection
