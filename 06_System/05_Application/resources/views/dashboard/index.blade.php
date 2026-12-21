
@extends('layouts.app')

@section('title', 'Dashboard | ASA Smart Farming')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Dashboard Smart Farming</h3>
        <p class="text-muted mb-0">
            Ringkasan informasi operasional pertanian dan peternakan ASA.
        </p>
    </div>

    {{-- RINGKASAN UTAMA --}}
    <div class="row g-3 mb-4">

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Lahan</div>
                    <div class="fs-3 fw-bold text-success">
                        {{ number_format($totalPlots, 0, ',', '.') }}
                    </div>
                    <small class="text-muted">
                        {{ number_format($totalArea, 2, ',', '.') }} m²
                    </small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Siklus Tanam Aktif</div>
                    <div class="fs-3 fw-bold text-success">
                        {{ number_format($activeCycles, 0, ',', '.') }}
                    </div>
                    <small class="text-muted">Siklus berstatus ongoing</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Panen Aktual</div>
                    <div class="fs-3 fw-bold text-success">
                        {{ number_format($totalHarvest, 2, ',', '.') }}
                    </div>
                    <small class="text-muted">kg sepanjang pencatatan</small>
                </div>
            </div>
        </div>

        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Populasi Ayam Terakhir</div>
                    <div class="fs-3 fw-bold text-success">
                        {{ $latestPopulation
                            ? number_format($latestPopulation->population, 0, ',', '.')
                            : '—' }}
                    </div>
                    <small class="text-muted">
                        {{ $latestPopulation?->effective_at
                            ? $latestPopulation->effective_at->format('d/m/Y')
                            : 'Belum ada pembaruan populasi' }}
                    </small>
                </div>
            </div>
        </div>

    </div>

    {{-- GRAFIK PANEN DAN KAPASITAS --}}
    <div class="row g-3 mb-4">

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-semibold mb-0">Realisasi Panen per Siklus</h5>
                </div>

                <div class="card-body">
                    <p class="text-muted small">
                        Total hasil panen aktual dari seluruh pencatatan pada setiap siklus tanam.
                    </p>

                    @if ($harvestChart->isNotEmpty())
                        <div style="height: 320px;">
                            <canvas id="harvestChart"></canvas>
                        </div>
                    @else
                        <div class="text-center text-muted py-5">
                            Belum ada data realisasi panen.
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="fw-semibold mb-0">Ketersediaan dan Kapasitas Pakan</h5>
                </div>

                <div class="card-body">

                    <div class="mb-3">
                        <small class="text-muted">
                            Total Jagung Dialokasikan untuk Pakan
                        </small>
                        <div class="fs-4 fw-bold text-success">
                            {{ number_format($allocatedMaize, 2, ',', '.') }} kg
                        </div>
                    </div>

                    <hr>

                    <div class="mb-3">
                        <small class="text-muted">
                            Kebutuhan Jagung dari Kalkulasi Terbaru
                        </small>
                        <div class="fs-4 fw-bold">
                            {{ $latestFeedCalculation
                                ? number_format((float) $latestFeedCalculation->maize_requirement_kg, 2, ',', '.')
                                : '—' }}
                            @if ($latestFeedCalculation)
                                <small class="fs-6 fw-normal">kg</small>
                            @endif
                        </div>
                    </div>

                    <hr>

                    <div>
                        <small class="text-muted">
                            Estimasi Kapasitas Ayam Terbaru
                        </small>
                        <div class="fs-4 fw-bold text-success">
                            {{ $latestCapacity
                                ? number_format($latestCapacity->estimated_capacity, 0, ',', '.')
                                : '—' }}
                            @if ($latestCapacity)
                                <small class="fs-6 fw-normal">ekor</small>
                            @endif
                        </div>
                    </div>

                    <small class="text-muted d-block mt-2">
                        Nilai merupakan hasil kalkulasi terakhir yang tersimpan.
                        Jagung dialokasikan bukan berarti stok akhir.
                    </small>

                </div>
            </div>
        </div>

    </div>

    {{-- AKTIVITAS TERBARU --}}
    <div class="row g-3">

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3 d-flex justify-content-between">
                    <h5 class="fw-semibold mb-0">Siklus Tanam Terbaru</h5>
                    <a href="{{ route('planting-cycles.index') }}"
                       class="small text-success text-decoration-none">
                        Lihat semua
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Lahan</th>
                                <th>Tanggal Tanam</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($recentCycles as $cycle)
                                <tr>
                                    <td class="ps-3">
                                        {{ $cycle->plot->plot_code ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $cycle->planted_at?->format('d/m/Y') ?? '—' }}
                                    </td>

                                    <td>
                                        @if ($cycle->status === 'ongoing')
                                            <span class="badge bg-success">Aktif</span>
                                        @elseif ($cycle->status === 'completed')
                                            <span class="badge bg-primary">Selesai</span>
                                        @else
                                            <span class="badge bg-secondary">
                                                {{ ucfirst($cycle->status) }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada siklus tanam.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card border-0 shadow-sm h-100">

                <div class="card-header bg-white py-3 d-flex justify-content-between">
                    <h5 class="fw-semibold mb-0">Panen Aktual Terbaru</h5>
                    <a href="{{ route('harvests.index') }}"
                       class="small text-success text-decoration-none">
                        Lihat semua
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">Tanggal</th>
                                <th>Lahan</th>
                                <th class="text-end">Panen (kg)</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($recentHarvests as $harvest)
                                <tr>
                                    <td class="ps-3">
                                        {{ $harvest->harvest_date?->format('d/m/Y') ?? '—' }}
                                    </td>

                                    <td>
                                        {{ $harvest->plantingCycle->plot->plot_code ?? '—' }}
                                    </td>

                                    <td class="text-end">
                                        {{ number_format((float) $harvest->harvest_weight_kg, 2, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada catatan panen.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

            </div>
        </div>

    </div>

</div>

{{-- GRAFIK CHART.JS --}}
@if ($harvestChart->isNotEmpty())
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const harvestCanvas = document.getElementById('harvestChart');

        new Chart(harvestCanvas, {
            type: 'bar',
            data: {
                labels: @json($harvestChart->pluck('label')),
                datasets: [{
                    label: 'Realisasi Panen (kg)',
                    data: @json($harvestChart->pluck('total_kg')),
                    borderRadius: 6,
                    backgroundColor: '#198754'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ' + Number(context.raw).toLocaleString('id-ID', {
                                    minimumFractionDigits: 2,
                                    maximumFractionDigits: 2
                                }) + ' kg';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Berat Panen (kg)'
                        }
                    }
                }
            }
        });
    </script>
@endif

@endsection
