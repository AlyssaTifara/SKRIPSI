
@extends('layouts.app')

@section('content')
@php
    $defaultEffectiveAt = old('effective_at')
        ? \Carbon\Carbon::parse(old('effective_at'), 'Asia/Jakarta')
        : now('Asia/Jakarta');
@endphp

<div class="container py-4">
    <div class="mb-4">
        <h3 class="mb-1">Pencatatan Populasi Ayam</h3>
        <p class="text-muted mb-0">
            Kelola jumlah populasi ayam dan riwayat perubahannya.
        </p>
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
            <strong>Populasi Ayam Terkini</strong>
        </div>

        <div class="card-body">
            <div class="d-flex align-items-baseline gap-2">
                <h2 class="mb-0">
                    {{ $currentPopulation !== null
                        ? number_format($currentPopulation, 0, ',', '.')
                        : 'Belum tersedia' }}
                </h2>

                @if ($currentPopulation !== null)
                    <span class="text-muted">ekor</span>
                @endif
            </div>

            <small class="text-muted">
                Berdasarkan catatan populasi yang sudah berlaku.
            </small>
        </div>
    </div>

    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white">
            <strong>Tambah Catatan Populasi</strong>
        </div>

        <div class="card-body">
            <form action="{{ route('population-updates.store') }}"
                  method="POST"
                  id="populationForm">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="population" class="form-label">
                            Jumlah Ayam (ekor)
                        </label>

                        <input type="number"
                               name="population"
                               id="population"
                               class="form-control @error('population') is-invalid @enderror"
                               min="1"
                               step="1"
                               value="{{ old('population') }}"
                               placeholder="Contoh: 250"
                               required>

                        @error('population')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror

                        <div class="form-text">
                            Masukkan jumlah ayam yang benar-benar tersedia.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="effectiveDate" class="form-label">
                            Tanggal Berlaku
                        </label>

                        <input type="date"
                               id="effectiveDate"
                               class="form-control"
                               value="{{ $defaultEffectiveAt->format('Y-m-d') }}"
                               required>
                    </div>

                    <div class="col-md-6">
                        <label for="effectiveHour" class="form-label">
                            Jam Berlaku (WIB)
                        </label>

                        <select id="effectiveHour" class="form-select" required>
                            @for ($hour = 0; $hour <= 23; $hour++)
                                <option value="{{ sprintf('%02d', $hour) }}"
                                    @selected($defaultEffectiveAt->format('H') === sprintf('%02d', $hour))>
                                    {{ sprintf('%02d', $hour) }}
                                </option>
                            @endfor
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label for="effectiveMinute" class="form-label">
                            Menit
                        </label>

                        <select id="effectiveMinute" class="form-select" required>
                            @for ($minute = 0; $minute <= 59; $minute++)
                                <option value="{{ sprintf('%02d', $minute) }}"
                                    @selected($defaultEffectiveAt->format('i') === sprintf('%02d', $minute))>
                                    {{ sprintf('%02d', $minute) }}
                                </option>
                            @endfor
                        </select>

                        <div class="form-text">
                            Menggunakan format 24 jam (00–23), zona waktu WIB (UTC+7).
                        </div>
                    </div>
                </div>

                <input type="hidden" name="effective_at" id="effectiveAt">

                <div class="mt-3">
                    <button type="submit" class="btn btn-success">
                        Simpan Catatan Populasi
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <strong>Riwayat Perubahan Populasi</strong>
        </div>

        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Jumlah Ayam</th>
                            <th>Tanggal Berlaku (WIB)</th>
                            <th>Dicatat Oleh</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($updates as $update)
                            <tr>
                                <td>{{ $updates->firstItem() + $loop->index }}</td>

                                <td>
                                    {{ number_format($update->population, 0, ',', '.') }} ekor
                                </td>

                                <td>
                                    {{ $update->effective_at
                                        ->timezone('Asia/Jakarta')
                                        ->format('d/m/Y H:i') }}
                                </td>

                                <td>{{ $update->recorder->name }}</td>

                                <td>
                                    @if ($update->effective_at->isFuture())
                                        <span class="badge bg-warning text-dark">
                                            Terjadwal
                                        </span>
                                    @elseif ($update->id === $currentUpdateId)
                                        <span class="badge bg-success">
                                            Berlaku
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">
                                            Riwayat
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    Belum ada catatan populasi ayam.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $updates->links() }}
        </div>
    </div>
</div>

<script>
    document.getElementById('populationForm').addEventListener('submit', function () {
        const date = document.getElementById('effectiveDate').value;
        const hour = document.getElementById('effectiveHour').value;
        const minute = document.getElementById('effectiveMinute').value;

        document.getElementById('effectiveAt').value =
            `${date}T${hour}:${minute}`;
    });
</script>
@endsection
