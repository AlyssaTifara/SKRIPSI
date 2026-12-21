<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePopulationUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'population' => [
                'required',
                'integer',
                'min:1',
                'max:4294967295',
            ],
            'effective_at' => [
                'required',
                'date',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'population.required' => 'Jumlah ayam wajib diisi.',
            'population.integer' => 'Jumlah ayam harus berupa bilangan bulat.',
            'population.min' => 'Jumlah ayam minimal 1 ekor.',
            'population.max' => 'Jumlah ayam melebihi batas sistem.',
            'effective_at.required' => 'Tanggal berlaku wajib diisi.',
            'effective_at.date' => 'Tanggal berlaku tidak valid.',
        ];
    }
}
