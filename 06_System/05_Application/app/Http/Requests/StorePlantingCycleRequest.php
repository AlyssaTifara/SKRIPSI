<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlantingCycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plot_id' => ['required', 'integer', 'exists:plots,id'],
            'planted_at' => ['required', 'date'],
            'expected_harvest_at' => ['nullable', 'date', 'after_or_equal:planted_at'],
            'cultivation_system' => ['required', 'string', 'max:50'],
        ];
    }
}