<?php

namespace App\Http\Requests\Api\V1\Merchant;

use App\Http\Requests\Api\BaseRequest;

class UpdateStockRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'stock_quantity' => ['required', 'integer', 'min:0'],
        ];
    }
}