<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        $reports = Report::with('creator')
            ->latest()
            ->paginate(10);

        return view('reports.index', compact('reports'));
    }

    public function store(
        Request $request,
        ReportService $service
    ): RedirectResponse {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => [
                'required',
                'date',
                'after_or_equal:period_start',
            ],
        ], [
            'period_start.required' => 'Tanggal awal wajib diisi.',
            'period_end.required' => 'Tanggal akhir wajib diisi.',
            'period_end.after_or_equal' =>
                'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $report = $service->generate(
            $validated,
            (int) auth()->id()
        );

        return redirect()
            ->route('reports.index')
            ->with(
                'success',
                'Laporan ' . $report->report_number . ' berhasil dibuat.'
            );
    }

    public function download(Report $report): StreamedResponse
    {
        abort_unless(
            $report->file_path
            && Storage::disk('public')->exists($report->file_path),
            404
        );

        return Storage::disk('public')->download(
            $report->file_path,
            $report->report_number . '.pdf'
        );
    }
}
