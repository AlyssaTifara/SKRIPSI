<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Plot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PlotService
{
    public function create(array $data): Plot
    {
        $validated = Validator::make($data, [
            'plot_code' => ['required', 'string', 'max:20', 'unique:plots,plot_code'],
            'length_m' => ['required', 'numeric', 'gt:0'],
            'width_m' => ['required', 'numeric', 'gt:0'],
        ])->validate();

        return DB::transaction(function () use ($validated) {
            $length = (float) $validated['length_m'];
            $width = (float) $validated['width_m'];

            return Plot::create([
                'plot_code' => $validated['plot_code'],
                'length_m' => $length,
                'width_m' => $width,
                'area_m2' => round($length * $width, 2),
            ]);
        });
    }

    public function update(Plot $plot, array $data): Plot
    {
        $validated = Validator::make($data, [
            'plot_code' => [
                'required',
                'string',
                'max:20',
                'unique:plots,plot_code,' . $plot->id,
            ],
            'length_m' => ['required', 'numeric', 'gt:0'],
            'width_m' => ['required', 'numeric', 'gt:0'],
        ])->validate();

        return DB::transaction(function () use ($plot, $validated) {
            $lockedPlot = Plot::query()
                ->lockForUpdate()
                ->findOrFail($plot->id);

            $length = (float) $validated['length_m'];
            $width = (float) $validated['width_m'];

            $lockedPlot->update([
                'plot_code' => $validated['plot_code'],
                'length_m' => $length,
                'width_m' => $width,
                'area_m2' => round($length * $width, 2),
            ]);

            return $lockedPlot->refresh();
        });
    }
}