<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                \Illuminate\Validation\Rule::unique('products', 'name')->ignore($this->route('product'))
            ],
            'external_id' => [
                'nullable',
                'string',
                'max:100',
                \Illuminate\Validation\Rule::unique('products', 'external_id')->ignore($this->route('product'))
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('products.name_attribute'),
        ];
    }
}
