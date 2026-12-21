
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Smart Farming ASA</title>

    <style>
        @page {
            margin: 35px 40px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #222;
        }

        h1 {
            font-size: 19px;
            margin-bottom: 5px;
        }

        h2 {
            font-size: 13px;
            margin-top: 20px;
            margin-bottom: 8px;
            border-bottom: 1px solid #777;
            padding-bottom: 5px;
        }

        h3 {
            font-size: 11px;
            margin-bottom: 6px;
        }

        p {
            margin: 4px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        th, td {
            border: 1px solid #ccc;
            padding: 6px;
            text-align: left;
        }

        th {
            background: #edf3ed;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .muted {
            color: #666;
        }

        .summary {
            width: 100%;
            margin-top: 12px;
        }

        .summary td {
            width: 50%;
            background: #f7f7f7;
        }

        .summary strong {
            font-size: 13px;
        }

        .section-note {
            color: #666;
            font-size: 9px;
            margin-bottom: 8px;
        }

        .footer {
            margin-top: 25px;
            border-top: 1px solid #ccc;
            padding-top: 8px;
            font-size: 9px;
            color: #666;
        }

        .page-break {
            page-break-before: always;
        }
    </style>
</head>

<body>

    <div class="center">
        <h1>KOMUNITAS ASA INDONESIA</h1>
        <h3>LAPORAN SMART FARMING</h3>

        <p>
            Periode:
            {{ $periodStart->format('d/m/Y') }}
            sampai
            {{ $periodEnd->format('d/m/Y') }}
        </p>

        <p class="muted">
            Nomor: {{ $reportNumber }}
        </p>
    </div>

    <hr>

    <h2>1. Ringkasan Laporan</h2>

    <table class="summary">
        <tr>
            <td>
                Luas Lahan Terdaftar<br>
                <strong>{{ number_format($totalArea, 2, ',', '.') }} m²</strong>
            </td>

            <td>
                Jumlah Siklus Tanam<br>
                <strong>{{ $cycles->count() }}</strong>
            </td>
        </tr>

        <tr>
            <td>
                Estimasi Produksi Jagung<br>
                <strong>{{ number_format($estimatedProduction, 2, ',', '.') }} kg</strong>
            </td>

            <td>
                Total Panen Aktual<br>
                <strong>{{ number_format($totalHarvest, 2, ',', '.') }} kg</strong>
            </td>
        </tr>

        <tr>
            <td>
                Jagung Dialokasikan untuk Pakan<br>
                <strong>{{ number_format($allocatedFeedMaize, 2, ',', '.') }} kg</strong>
            </td>

            <td>
                Kebutuhan Jagung Hasil Kalkulasi<br>
                <strong>{{ number_format($totalMaizeRequirement, 2, ',', '.') }} kg</strong>
            </td>
        </tr>
    </table>

    <p class="section-note">
        Ringkasan dihitung dari catatan yang tercatat dalam periode laporan.
    </p>

    <h2>2. Data Lahan</h2>

    <table>
        <thead>
            <tr>
                <th>Kode Lahan</th>
                <th>Panjang (m)</th>
                <th>Lebar (m)</th>
                <th>Luas (m²)</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($plots as $plot)
                <tr>
                    <td>{{ $plot->plot_code }}</td>
                    <td>{{ number_format($plot->length_m, 2, ',', '.') }}</td>
                    <td>{{ number_format($plot->width_m, 2, ',', '.') }}</td>
                    <td>{{ number_format($plot->area_m2, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" class="center">Belum ada data lahan.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>3. Siklus Tanam</h2>

    <table>
        <thead>
            <tr>
                <th>Lahan</th>
                <th>Siklus</th>
                <th>Tanggal Tanam</th>
                <th>Perkiraan Panen</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($cycles as $cycle)
                <tr>
                    <td>{{ $cycle->plot->plot_code ?? '-' }}</td>
                    <td>{{ $cycle->cycle_number }}</td>
                    <td>{{ $cycle->planted_at?->format('d/m/Y') }}</td>
                    <td>{{ $cycle->expected_harvest_at?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ ucfirst($cycle->status) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">
                        Tidak ada siklus tanam pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>4. Hasil Prediksi Produksi</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal Prediksi</th>
                <th>Lahan</th>
                <th>Hasil Prediksi (Mg/ha)</th>
                <th>Estimasi Produksi (kg)</th>
                <th>Model</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($predictions as $prediction)
                <tr>
                    <td>{{ $prediction->predicted_at?->format('d/m/Y') }}</td>
                    <td>{{ $prediction->plantingCycle->plot->plot_code ?? '-' }}</td>
                    <td>{{ number_format((float) $prediction->predicted_yield, 3, ',', '.') }}</td>
                    <td>
                        {{ $prediction->productionEstimate
                            ? number_format((float) $prediction->productionEstimate->estimated_production_kg, 2, ',', '.')
                            : '-' }}
                    </td>
                    <td>{{ $prediction->modelVersion->version_name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">
                        Tidak ada hasil prediksi pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>5. Panen Aktual dan Alokasi</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Lahan</th>
                <th>Hasil Panen (kg)</th>
                <th>Untuk Pakan (kg)</th>
                <th>Penggunaan Lain (kg)</th>
                <th>Belum Dialokasikan (kg)</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($harvests as $harvest)
                <tr>
                    <td>{{ $harvest->harvest_date?->format('d/m/Y') }}</td>
                    <td>{{ $harvest->plantingCycle->plot->plot_code ?? '-' }}</td>
                    <td class="right">
                        {{ number_format((float) $harvest->harvest_weight_kg, 2, ',', '.') }}
                    </td>
                    <td class="right">
                        {{ number_format((float) ($harvest->allocation?->feed_kg ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="right">
                        {{ number_format((float) ($harvest->allocation?->other_kg ?? 0), 2, ',', '.') }}
                    </td>
                    <td class="right">
                        {{ number_format((float) ($harvest->allocation?->unallocated_kg ?? 0), 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="center">
                        Tidak ada catatan panen pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>6. Pembaruan Populasi Ayam</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal Efektif</th>
                <th>Jumlah Ayam (ekor)</th>
                <th>Dicatat Oleh</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($populationUpdates as $population)
                <tr>
                    <td>{{ $population->effective_at?->format('d/m/Y') }}</td>
                    <td>{{ number_format($population->population, 0, ',', '.') }}</td>
                    <td>{{ $population->recorder->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="center">
                        Tidak ada pembaruan populasi pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>7. Kalkulasi Kebutuhan Pakan</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Populasi</th>
                <th>Pakan/ekor/hari (g)</th>
                <th>Jagung (%)</th>
                <th>Periode (hari)</th>
                <th>Kebutuhan Jagung (kg)</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($feedCalculations as $calculation)
                <tr>
                    <td>{{ $calculation->calculated_at?->format('d/m/Y') }}</td>
                    <td>{{ number_format($calculation->population_snapshot, 0, ',', '.') }}</td>
                    <td>{{ number_format((float) $calculation->feed_per_bird_g, 2, ',', '.') }}</td>
                    <td>{{ number_format((float) $calculation->maize_percentage, 2, ',', '.') }}%</td>
                    <td>{{ $calculation->period_days }}</td>
                    <td class="right">
                        {{ number_format((float) $calculation->maize_requirement_kg, 2, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="center">
                        Tidak ada kalkulasi kebutuhan pakan pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>8. Estimasi Kapasitas Ayam</h2>

    <table>
        <thead>
            <tr>
                <th>Tanggal Kalkulasi</th>
                <th>Jagung Tersedia (kg)</th>
                <th>Jagung (%)</th>
                <th>Periode (hari)</th>
                <th>Estimasi Kapasitas (ekor)</th>
            </tr>
        </thead>

        <tbody>
            @forelse ($capacityCalculations as $capacity)
                <tr>
                    <td>{{ $capacity->calculated_at?->format('d/m/Y') }}</td>
                    <td>{{ number_format((float) $capacity->available_maize_kg, 2, ',', '.') }}</td>
                    <td>{{ number_format((float) $capacity->maize_percentage, 2, ',', '.') }}%</td>
                    <td>{{ $capacity->period_days }}</td>
                    <td>{{ number_format($capacity->estimated_capacity, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="center">
                        Tidak ada kalkulasi kapasitas pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <h2>9. Kalkulasi Formulasi Pakan</h2>

    @forelse ($formulationCalculations as $calculation)
        <h3>
            {{ $calculation->formulation->formulation_name ?? '-' }}
            — Versi {{ $calculation->formulation->version ?? '-' }}
        </h3>

        <p>
            Tanggal: {{ $calculation->calculated_at?->format('d/m/Y') }}
            |
            Berat jagung:
            {{ number_format((float) $calculation->maize_weight_kg, 3, ',', '.') }} kg
            |
            Total pakan:
            {{ number_format((float) $calculation->total_feed_kg, 3, ',', '.') }} kg
        </p>

        <table>
            <thead>
                <tr>
                    <th>Bahan</th>
                    <th>Komposisi (%)</th>
                    <th>Berat (kg)</th>
                </tr>
            </thead>

            <tbody>
                @foreach ($calculation->items as $item)
                    <tr>
                        <td>{{ $item->ingredient_name }}</td>
                        <td class="right">
                            {{ number_format((float) $item->percentage, 2, ',', '.') }}%
                        </td>
                        <td class="right">
                            {{ number_format((float) $item->weight_kg, 3, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="muted">
            Tidak ada kalkulasi formulasi pakan pada periode ini.
        </p>
    @endforelse

    <div class="footer">
        <p>
            Dibuat oleh: {{ $generatedBy->name }}
        </p>

        <p>
            Waktu pembuatan: {{ $generatedAt->format('d/m/Y H:i') }} WIB
        </p>

        <p>
            Dokumen ini dihasilkan oleh Sistem Smart Farming ASA Indonesia.
        </p>
    </div>

</body>
</html>
