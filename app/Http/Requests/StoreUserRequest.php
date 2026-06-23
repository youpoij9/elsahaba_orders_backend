<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'phone'    => ['required', 'string', 'regex:/^(01[0-9]{9}|\+?[1-9]\d{6,14})$/', 'unique:users,phone'],
            'password' => 'required|string|min:8',
            'role'     => 'required|string|in:manager,inventory_manager,accountant,worker,driver,sales_rep',
        ];
    }

    public function attributes(): array
    {
        return [
            'name'     => __('users.name_attribute'),
            'email'    => __('users.email_attribute'),
            'phone'    => __('users.phone_attribute'),
            'password' => __('users.password_attribute'),
            'role'     => __('users.role_attribute'),
        ];
    }
}
