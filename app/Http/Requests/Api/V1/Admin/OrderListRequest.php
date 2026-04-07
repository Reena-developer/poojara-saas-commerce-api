<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\BaseRequest;

class OrderListRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'status'      => ['nullable', 'string', 'in:placed,processing,shipped,delivered,cancelled'],
            'merchant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'date_from'   => ['nullable', 'date'],
            'date_to'     => ['nullable', 'date', 'after_or_equal:date_from'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'        => ['nullable', 'integer', 'min:1'],
        ];
    }
}