<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'       => 'required|string|max:255',
            'user_ids'   => 'nullable|array',
            'user_ids.*' => 'integer|exists:users,id',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'     => __('vans.name_attribute'),
            'user_ids' => __('vans.user_ids_attribute'),
        ];
    }
}
