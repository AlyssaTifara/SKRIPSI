<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreActualHarvestRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $amount = str_replace(',', '.', (string) $this->input('harvest_amount', ''));
        $unit = $this->input('harvest_unit');

        $factors = [
            'kg' => 1,
            'kuintal' => 100,
            'ton' => 1000,
        ];

        $weightKg = null;

        if (is_numeric($amount) && isset($factors[$unit])) {
            $weightKg = round((float) $amount * $factors[$unit], 1);
        }

        $this->merge([
            'harvest_amount' => $amount,
            'harvest_weight_kg' => $weightKg,
        ]);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'planting_cycle_id' => [
                'required',
                'integer',
                'exists:planting_cycles,id',
            ],
            'harvest_date' => [
                'required',
                'date',
            ],
            'harvest_amount' => [
                'required',
                'numeric',
                'gt:0',
            ],
            'harvest_unit' => [
                'required',
                'in:kg,kuintal,ton',
            ],
            'harvest_weight_kg' => [
                'required',
                'numeric',
                'min:0.1',
                'max:99999999999.9',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'harvest_amount.required' => 'Berat panen wajib diisi.',
            'harvest_amount.numeric' => 'Berat panen harus berupa angka.',
            'harvest_amount.gt' => 'Berat panen harus lebih dari nol.',
            'harvest_unit.in' => 'Pilih satuan berat yang tersedia.',
            'harvest_weight_kg.min' => 'Berat panen minimal 0,1 kg.',
            'harvest_weight_kg.max' => 'Berat panen melebihi kapasitas penyimpanan sistem.',
        ];
    }
}
