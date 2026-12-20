<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHarvestAllocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'feed_kg' => ['required', 'numeric', 'min:0', 'max:999999999.9'],
            'other_kg' => ['required', 'numeric', 'min:0', 'max:999999999.9'],
        ];
    }
}