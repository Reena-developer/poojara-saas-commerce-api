<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\BaseRequest;

class MerchantListRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'status'   => ['nullable', 'string', 'in:pending,approved,rejected'],
            'search'   => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'     => ['nullable', 'integer', 'min:1'],
        ];
    }
}