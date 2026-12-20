<?php

namespace App\Services;

use App\Models\FeedFormulation;
use App\Models\FormulationCalculation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FormulationCalculationService
{
    private const MAIZE_ALIASES = [
        'jagung',
        'maize',
        'corn',
        'jagung giling',
        'ground maize',
        'yellow maize',
        'maize grain',
    ];

    public function calculate(array $data): FormulationCalculation
    {
        $validated = Validator::make($data, [
            'formulation_id' => [
                'required',
                'integer',
                'exists:feed_formulations,id',
            ],
            'created_by' => [
                'required',
                'integer',
                'exists:users,id',
            ],
            'maize_weight_kg' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999.999',
            ],
        ])->validate();

        $maizeWeight = (float) $validated['maize_weight_kg'];

        if (!is_finite($maizeWeight)) {
            throw ValidationException::withMessages([
                'maize_weight_kg' => 'Berat jagung harus berupa angka yang valid.',
            ]);
        }

        if (preg_match('/^\d+(?:\.\d{1,3})?$/', (string) $validated['maize_weight_kg']) !== 1) {
            throw ValidationException::withMessages([
                'maize_weight_kg' => 'Berat jagung maksimal menggunakan 3 angka desimal.',
            ]);
        }

        return DB::transaction(function () use ($validated, $maizeWeight) {
            $formulation = FeedFormulation::query()
                ->lockForUpdate()
                ->findOrFail($validated['formulation_id']);

            $items = $formulation->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'formulation_id' => 'Formulasi belum memiliki komposisi bahan.',
                ]);
            }

            $totalPercentage = 0.0;

            foreach ($items as $item) {
                $percentage = (float) $item->percentage;

                if (!is_finite($percentage) || $percentage < 0 || $percentage > 100) {
                    throw ValidationException::withMessages([
                        'formulation_id' => 'Terdapat persentase bahan yang tidak valid.',
                    ]);
                }

                $totalPercentage += $percentage;
            }

            if (abs($totalPercentage - 100.0) > 0.0001) {
                throw ValidationException::withMessages([
                    'formulation_id' => 'Total persentase seluruh bahan harus tepat 100%.',
                ]);
            }

            $maizeItems = $items->filter(function ($item) {
                $name = strtolower(trim($item->ingredient_name));

                return in_array($name, self::MAIZE_ALIASES, true);
            });

            if ($maizeItems->count() !== 1) {
                throw ValidationException::withMessages([
                    'formulation_id' => 'Formulasi harus memiliki tepat satu bahan jagung dengan nama yang dikenali.',
                ]);
            }

            $maizeItem = $maizeItems->first();
            $maizePercentage = (float) $maizeItem->percentage;

            if ($maizePercentage <= 0) {
                throw ValidationException::withMessages([
                    'formulation_id' => 'Persentase jagung harus lebih dari 0%.',
                ]);
            }

            $totalFeed = $maizeWeight / ($maizePercentage / 100);

            if (!is_finite($totalFeed) || $totalFeed <= 0 || $totalFeed > 999999999.999) {
                throw ValidationException::withMessages([
                    'maize_weight_kg' => 'Hasil perhitungan total pakan berada di luar batas yang didukung.',
                ]);
            }

            $calculation = FormulationCalculation::create([
                'formulation_id' => $formulation->id,
                'created_by' => $validated['created_by'],
                'maize_weight_kg' => round($maizeWeight, 3),
                'total_feed_kg' => round($totalFeed, 3),
                'calculated_at' => now(),
            ]);

            foreach ($items as $item) {
                $percentage = (float) $item->percentage;

                // Berat jagung mengikuti input pengguna secara langsung.
                // Bahan lainnya dihitung dari total pakan.
                $weight = $item->id === $maizeItem->id
                    ? $maizeWeight
                    : $totalFeed * ($percentage / 100);

                $calculation->items()->create([
                    'ingredient_name' => $item->ingredient_name,
                    'percentage' => $percentage,
                    'weight_kg' => round($weight, 3),
                ]);
            }

            return $calculation->load(['formulation', 'items']);
        });
    }
}