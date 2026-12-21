<?php

namespace App\Services;

use App\Models\PopulationUpdate;

class PopulationUpdateService
{
    public function create(array $data): PopulationUpdate
    {
        return PopulationUpdate::create([
            'recorded_by' => $data['recorded_by'],
            'population' => $data['population'],
            'effective_at' => $data['effective_at'],
        ]);
    }
}
