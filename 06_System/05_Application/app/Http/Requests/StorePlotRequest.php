<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePlotRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plot_code' => ['required', 'string', 'max:50', 'unique:plots,plot_code'],
            'length_m' => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'width_m' => ['required', 'numeric', 'gt:0', 'max:99999999'],
        ];
    }
}
