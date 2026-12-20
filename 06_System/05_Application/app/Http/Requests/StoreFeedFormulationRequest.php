<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFeedFormulationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'formulation_name' => ['required', 'string', 'max:150'],
            'source_name' => ['required', 'string', 'max:255'],
            'source_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'items' => ['required', 'array', 'min:2'],
            'items.*.ingredient_name' => ['required', 'string', 'max:150'],
            'items.*.percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
        ];
    }
}