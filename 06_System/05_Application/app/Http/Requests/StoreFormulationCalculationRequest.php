<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFormulationCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'formulation_id' => ['required', 'integer', 'exists:feed_formulations,id'],
            'maize_weight_kg' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
        ];
    }
}