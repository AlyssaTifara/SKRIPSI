<?php

namespace App\Services;

use App\Models\FeedFormulation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FeedFormulationService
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

    public function create(array $data): FeedFormulation
    {
        $validated = $this->validateData($data);

        return DB::transaction(function () use ($validated) {
            $this->validateComposition($validated['items']);

            $formulation = FeedFormulation::create([
                'formulation_name' => $validated['formulation_name'],
                'source_name' => $validated['source_name'],
                'source_year' => $validated['source_year'],
                'version' => 1,
            ]);

            $this->saveItems($formulation, $validated['items']);

            return $formulation->load('items');
        });
    }

    public function createNewVersion(
        FeedFormulation $previousVersion,
        array $data = []
    ): FeedFormulation {
        return DB::transaction(function () use ($previousVersion, $data) {
            $previousVersion = FeedFormulation::query()
                ->lockForUpdate()
                ->findOrFail($previousVersion->id);

            $items = $data['items'] ?? $previousVersion->items()
                ->get()
                ->map(fn ($item) => [
                    'ingredient_name' => $item->ingredient_name,
                    'percentage' => $item->percentage,
                ])
                ->toArray();

            $validated = $this->validateData([
                'formulation_name' => $data['formulation_name']
                    ?? $previousVersion->formulation_name,
                'source_name' => $data['source_name']
                    ?? $previousVersion->source_name,
                'source_year' => $data['source_year']
                    ?? $previousVersion->source_year,
                'items' => $items,
            ]);

            $this->validateComposition($validated['items']);

            $nextVersion = (int) FeedFormulation::query()
                ->where('formulation_name', $previousVersion->formulation_name)
                ->lockForUpdate()
                ->max('version') + 1;

            $newFormulation = FeedFormulation::create([
                'formulation_name' => $validated['formulation_name'],
                'source_name' => $validated['source_name'],
                'source_year' => $validated['source_year'],
                'version' => $nextVersion,
            ]);

            $this->saveItems($newFormulation, $validated['items']);

            return $newFormulation->load('items');
        });
    }

    private function validateData(array $data): array
    {
        return Validator::make($data, [
            'formulation_name' => [
                'required',
                'string',
                'max:255',
            ],
            'source_name' => [
                'required',
                'string',
                'max:255',
            ],
            'source_year' => [
                'required',
                'integer',
                'min:1900',
                'max:' . ((int) date('Y') + 1),
            ],
            'items' => [
                'required',
                'array',
                'min:1',
            ],
            'items.*.ingredient_name' => [
                'required',
                'string',
                'max:255',
                'distinct:ignore_case',
            ],
            'items.*.percentage' => [
                'required',
                'numeric',
                'min:0',
                'max:100',
            ],
        ])->validate();
    }

    private function validateComposition(array $items): void
    {
        $total = 0.0;
        $maizeCount = 0;

        foreach ($items as $item) {
            $percentage = (float) $item['percentage'];

            if (!is_finite($percentage)) {
                throw ValidationException::withMessages([
                    'items' => 'Persentase bahan harus berupa angka yang valid.',
                ]);
            }

            $total += $percentage;

            $name = strtolower(trim($item['ingredient_name']));

            if (in_array($name, self::MAIZE_ALIASES, true)) {
                $maizeCount++;
            }
        }

        if (abs($total - 100.0) > 0.0001) {
            throw ValidationException::withMessages([
                'items' => 'Total persentase seluruh bahan harus 100%.',
            ]);
        }

        if ($maizeCount !== 1) {
            throw ValidationException::withMessages([
                'items' => 'Formulasi harus memiliki tepat satu bahan jagung dengan nama yang dikenali.',
            ]);
        }
    }

    private function saveItems(
        FeedFormulation $formulation,
        array $items
    ): void {
        foreach ($items as $item) {
            $formulation->items()->create([
                'ingredient_name' => trim($item['ingredient_name']),
                'percentage' => round((float) $item['percentage'], 4),
            ]);
        }
    }
}