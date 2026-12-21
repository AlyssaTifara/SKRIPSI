
@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="mb-4">
        <h3 class="fw-bold mb-1">Referensi Formulasi Pakan</h3>
        <p class="text-muted mb-0">
            Komposisi bahan pakan berdasarkan literatur yang digunakan sebagai acuan kalkulasi.
        </p>
    </div>

    @forelse ($formulations as $formulation)
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                    <div>
                        <h5 class="fw-bold mb-1">
                            {{ $formulation->formulation_name }}
                        </h5>
                        <div class="text-muted small">
                            Sumber: {{ $formulation->source_name }}
                            ({{ $formulation->source_year }})
                        </div>
                    </div>

                    <span class="badge bg-success">
                        Versi {{ $formulation->version }}
                    </span>
                </div>
            </div>

            <div class="card-body">
                <h6 class="fw-semibold mb-3">Komposisi Bahan</h6>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-3">
                        <thead class="table-light">
                            <tr>
                                <th>Bahan Pakan</th>
                                <th class="text-end">Persentase</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($formulation->items as $item)
                                <tr>
                                    <td>{{ $item->ingredient_name }}</td>
                                    <td class="text-end">
                                        {{ number_format((float) $item->percentage, 2, ',', '.') }}%
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th>Total</th>
                                <th class="text-end">
                                    {{ number_format((float) $formulation->items->sum('percentage'), 2, ',', '.') }}%
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="alert alert-light border mb-0">
                    <small class="text-muted">
                        Komposisi ini merupakan referensi literatur yang telah
                        ditetapkan dalam sistem. Pengguna dapat menggunakannya
                        melalui halaman Kalkulasi Formulasi Pakan.
                    </small>
                </div>
            </div>
        </div>
    @empty
        <div class="alert alert-info">
            Belum tersedia referensi formulasi pakan.
        </div>
    @endforelse
</div>
@endsection
