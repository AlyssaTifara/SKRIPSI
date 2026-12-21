
@extends('layouts.app')

@section('content')
<div class="container py-4">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Laporan</h3>
        <p class="text-muted mb-0">
            Buat dan unduh laporan aktivitas Smart Farming ASA.
        </p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h5 class="fw-semibold mb-0">Buat Laporan Baru</h5>
        </div>

        <div class="card-body">
            <form action="{{ route('reports.store') }}" method="POST">
                @csrf

                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="period_start" class="form-label">
                            Periode Awal
                        </label>

                        <input
                            type="date"
                            name="period_start"
                            id="period_start"
                            class="form-control"
                            value="{{ old('period_start') }}"
                            required
                        >
                    </div>

                    <div class="col-md-5">
                        <label for="period_end" class="form-label">
                            Periode Akhir
                        </label>

                        <input
                            type="date"
                            name="period_end"
                            id="period_end"
                            class="form-control"
                            value="{{ old('period_end') }}"
                            required
                        >
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button
                            type="submit"
                            class="btn btn-success w-100"
                        >
                            Buat PDF
                        </button>
                    </div>
                </div>
            </form>

            <small class="text-muted d-block mt-3">
                Laporan mengambil data berdasarkan tanggal pencatatan
                masing-masing aktivitas.
            </small>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="fw-semibold mb-0">Riwayat Laporan</h5>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Nomor Laporan</th>
                            <th>Periode</th>
                            <th>Dibuat Oleh</th>
                            <th>Tanggal Dibuat</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($reports as $report)
                            <tr>
                                <td class="ps-3 fw-semibold">
                                    {{ $report->report_number }}
                                </td>

                                <td>
                                    {{ $report->period_start?->format('d/m/Y') }}
                                    -
                                    {{ $report->period_end?->format('d/m/Y') }}
                                </td>

                                <td>
                                    {{ $report->creator->name ?? '-' }}
                                </td>

                                <td>
                                    {{ $report->created_at?->format('d/m/Y H:i') }}
                                </td>

                                <td class="text-center">
                                    <a
                                        href="{{ route('reports.download', $report) }}"
                                        class="btn btn-sm btn-outline-success"
                                    >
                                        Unduh PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted">
                                    Belum ada laporan yang dibuat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($reports->hasPages())
            <div class="card-footer bg-white">
                {{ $reports->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
