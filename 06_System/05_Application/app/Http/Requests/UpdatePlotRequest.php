<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $plot = $this->route('plot');

        return [
            'plot_code' => [
                'required', 'string', 'max:50',
                Rule::unique('plots', 'plot_code')->ignore($plot),
            ],
            'length_m' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'width_m' => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ];
    }
}
