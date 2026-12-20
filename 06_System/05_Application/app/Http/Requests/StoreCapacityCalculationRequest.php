<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCapacityCalculationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'feed_per_bird_g' => ['required', 'numeric', 'gt:0'],
            'maize_percentage' => ['required', 'numeric', 'gt:0', 'lte:100'],
            'period_days' => ['required', 'integer', 'between:1,36500'],
        ];
    }
}