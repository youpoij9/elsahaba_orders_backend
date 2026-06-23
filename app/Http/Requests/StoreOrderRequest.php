<?php

namespace App\Http\Requests;

use App\Enums\OrderType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:255'],
            'van_id'        => ['nullable', 'exists:vans,id'],
            'type'          => ['required', Rule::enum(OrderType::class)],
            'items'         => ['required', 'array', 'min:1'],
            'items.*.product_id'   => ['required', 'integer', 'exists:products,id'],
            'items.*.ordered_qty'  => ['required', 'numeric', 'min:0.01'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => __('orders.items_required'),
            'items.min'      => __('orders.items_required'),
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_name'       => __('orders.customer_name_attribute'),
            'van_id'              => __('orders.van_id_attribute'),
            'type'                => __('orders.type_attribute'),
            'items'               => __('orders.items_attribute'),
            'items.*.product_id'  => __('orders.product_id_attribute'),
            'items.*.ordered_qty' => __('orders.ordered_qty_attribute'),
        ];
    }
}
