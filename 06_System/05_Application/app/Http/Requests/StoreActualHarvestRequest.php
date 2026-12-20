<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreActualHarvestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'planting_cycle_id' => ['required', 'integer', 'exists:planting_cycles,id'],
            'harvest_date' => ['required', 'date'],
            'harvest_weight_kg' => ['required', 'numeric', 'min:0', 'max:999999999.9'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}