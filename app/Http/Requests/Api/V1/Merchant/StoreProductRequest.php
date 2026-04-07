<?php

namespace App\Http\Requests\Api\V1\Merchant;

use App\Http\Requests\Api\BaseRequest;

class StoreProductRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name'           => ['required', 'string', 'max:255'],
            'sku'            => ['required', 'string', 'max:100', 'unique:products,sku'],
            'description'    => ['nullable', 'string'],
            'price'          => ['required', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'status'         => ['nullable', 'string', 'in:active,inactive'],
            'images'         => ['nullable', 'array', 'max:5'],
            'images.*'       => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}