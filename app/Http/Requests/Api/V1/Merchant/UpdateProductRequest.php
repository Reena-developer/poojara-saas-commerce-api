<?php

namespace App\Http\Requests\Api\V1\Merchant;

use App\Http\Requests\Api\BaseRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $productId = $this->route('product');

        return [
            'name'           => ['sometimes', 'string', 'max:255'],
            'sku'            => ['sometimes', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'description'    => ['nullable', 'string'],
            'price'          => ['sometimes', 'numeric', 'min:0'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'status'         => ['sometimes', 'string', 'in:active,inactive'],
            'images'         => ['nullable', 'array', 'max:5'],
            'images.*'       => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}