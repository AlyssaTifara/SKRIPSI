
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Kalkulasi Formulasi Pakan</h3>
        <p class="text-muted mb-0">
            Hitung kebutuhan seluruh bahan berdasarkan berat jagung dan formulasi yang dipilih.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Kalkulasi gagal:</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-semibold">Buat Kalkulasi Baru</h5>
        </div>

        <div class="card-body">
            @if ($formulations->isEmpty())
                <div class="alert alert-warning mb-0">
                    Belum tersedia referensi komposisi formulasi pakan.
                </div>
            @else
                <form
                    action="{{ route('formulation-calculations.store') }}"
                    method="POST"
                >
                    @csrf

                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="formulation_id" class="form-label">
                                Pilih Formulasi
                            </label>

                            <select
                                name="formulation_id"
                                id="formulation_id"
                                class="form-select"
                                required
                            >
                                <option value="">-- Pilih formulasi --</option>

                                @foreach ($formulations as $formulation)
                                    <option
                                        value="{{ $formulation->id }}"
                                        @selected(old('formulation_id') == $formulation->id)
                                    >
                                        {{ $formulation->formulation_name }}
                                        — Versi {{ $formulation->version }}
                                        ({{ $formulation->source_name }},
                                        {{ $formulation->source_year }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-5">
                            <label for="maize_weight_kg" class="form-label">
                                Berat Jagung (kg)
                            </label>

                            <input
                                type="number"
                                name="maize_weight_kg"
                                id="maize_weight_kg"
                                class="form-control"
                                value="{{ old('maize_weight_kg') }}"
                                min="0.001"
                                max="999999999.999"
                                step="0.001"
                                placeholder="Contoh: 25.500"
                                required
                            >

                            <small class="text-muted">
                                Masukkan berat jagung sebagai dasar perhitungan.
                            </small>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button
                            type="submit"
                            class="btn btn-success"
                        >
                            Hitung Formulasi
                        </button>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <div class="mb-3">
        <h5 class="fw-bold mb-1">Riwayat Kalkulasi</h5>
        <p class="text-muted mb-0">
            Hasil kalkulasi tersimpan berdasarkan komposisi formulasi
            yang digunakan saat perhitungan.
        </p>
    </div>

    @forelse ($calculations as $calculation)
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h6 class="fw-bold mb-1">
                            {{ $calculation->formulation->formulation_name ?? 'Formulasi tidak tersedia' }}
                            — Versi {{ $calculation->formulation->version ?? '-' }}
                        </h6>

                        <small class="text-muted">
                            Sumber:
                            {{ $calculation->formulation->source_name ?? '-' }}
                            ({{ $calculation->formulation->source_year ?? '-' }})
                        </small>
                    </div>

                    <small class="text-muted">
                        {{ $calculation->calculated_at
                            ? \Carbon\Carbon::parse($calculation->calculated_at)->format('d/m/Y H:i')
                            : '-' }}
                    </small>
                </div>
            </div>

            <div class="card-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block">Berat Jagung</small>
                            <strong class="fs-5">
                                {{ number_format((float) $calculation->maize_weight_kg, 3, ',', '.') }}
                                kg
                            </strong>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="p-3 bg-light rounded">
                            <small class="text-muted d-block">Total Pakan</small>
                            <strong class="fs-5 text-success">
                                {{ number_format((float) $calculation->total_feed_kg, 3, ',', '.') }}
                                kg
                            </strong>
                        </div>
                    </div>
                </div>

                <h6 class="fw-semibold mb-2">Rincian Kebutuhan Bahan</h6>

                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Bahan Pakan</th>
                                <th class="text-end">Komposisi (%)</th>
                                <th class="text-end">Berat (kg)</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($calculation->items as $item)
                                <tr>
                                    <td>{{ $item->ingredient_name }}</td>
                                    <td class="text-end">
                                        {{ number_format((float) $item->percentage, 2, ',', '.') }}%
                                    </td>
                                    <td class="text-end">
                                        {{ number_format((float) $item->weight_kg, 3, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <small class="text-muted">
                        Dihitung oleh:
                        {{ $calculation->creator->name ?? '-' }}
                    </small>
                </div>
            </div>
        </div>
    @empty
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5 text-muted">
                Belum ada riwayat kalkulasi formulasi pakan.
            </div>
        </div>
    @endforelse

</div>
@endsection
