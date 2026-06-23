<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'  => 'required|string|max:255',
            'phone' => ['required', 'string', 'regex:/^(01[0-9]{9}|\+?[1-9]\d{6,14})$/', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($this->route('user'))],
            'role'  => 'required|string|in:manager,inventory_manager,accountant,worker,driver,sales_rep',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'  => __('users.name_attribute'),
            'phone' => __('users.phone_attribute'),
            'role'  => __('users.role_attribute'),
        ];
    }
}
