<?php

namespace Database\Seeders;

use App\Models\FeedFormulation;
use App\Services\FeedFormulationService;
use Illuminate\Database\Seeder;

class FeedFormulationSeeder extends Seeder
{
    public function run(): void
    {
        $name = 'Formula Pakan Layer – Gunjević 2023';

        $items = [
            ['ingredient_name' => 'Jagung giling', 'percentage' => 60],
            ['ingredient_name' => 'Bungkil kedelai', 'percentage' => 26.2],
            ['ingredient_name' => 'Minyak bunga matahari', 'percentage' => 3],
            ['ingredient_name' => 'Kalsium karbonat', 'percentage' => 8.8],
            ['ingredient_name' => 'Monokalsium fosfat', 'percentage' => 1.2],
            ['ingredient_name' => 'Garam', 'percentage' => 0.4],
            ['ingredient_name' => 'DL-Metionin', 'percentage' => 0.15],
            ['ingredient_name' => 'Premiks vitamin', 'percentage' => 0.12],
            ['ingredient_name' => 'TRT Poultry Pack', 'percentage' => 0.13],
        ];

        $latest = FeedFormulation::where('formulation_name', $name)
            ->orderByDesc('version')
            ->first();

        // Jangan membuat duplikat jika seeder dijalankan ulang.
        if ($latest) {
            $existing = $latest->items()
                ->get()
                ->map(fn ($item) => [
                    'ingredient_name' => $item->ingredient_name,
                    'percentage' => (float) $item->percentage,
                ])
                ->sortBy('ingredient_name')
                ->values()
                ->toArray();

            $expected = collect($items)
                ->sortBy('ingredient_name')
                ->values()
                ->toArray();

            if ($existing == $expected) {
                return;
            }

            app(FeedFormulationService::class)->createNewVersion(
                $latest,
                ['items' => $items]
            );

            return;
        }

        app(FeedFormulationService::class)->create([
            'formulation_name' => $name,
            'source_name' => 'Gunjević et al.',
            'source_year' => 2023,
            'items' => $items,
        ]);
    }
}
