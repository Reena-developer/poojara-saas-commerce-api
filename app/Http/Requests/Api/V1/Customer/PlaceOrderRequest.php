<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Http\Requests\Api\BaseRequest;

class PlaceOrderRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'tenant_id'          => ['required', 'integer', 'exists:tenants,id'],
            'notes'              => ['nullable', 'string', 'max:500'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required'              => 'Order must contain at least one item.',
            'items.*.product_id.required' => 'Each item must have a product_id.',
            'items.*.quantity.min'        => 'Quantity must be at least 1.',
        ];
    }
}