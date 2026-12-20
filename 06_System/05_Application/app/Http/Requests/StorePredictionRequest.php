<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePredictionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'planting_cycle_id' => ['required', 'integer', 'exists:planting_cycles,id'],
            'model_version_id' => ['required', 'integer', 'exists:model_versions,id'],
            'predicted_yield' => ['required', 'numeric', 'min:0'],
            'input_snapshot' => ['required', 'array'],
        ];
    }
}
