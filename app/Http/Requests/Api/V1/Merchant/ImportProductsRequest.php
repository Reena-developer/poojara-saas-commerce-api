<?php

namespace App\Http\Requests\Api\V1\Merchant;

use App\Http\Requests\Api\BaseRequest;

class ImportProductsRequest extends BaseRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'], // 10MB max
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Import file must be a CSV.',
            'file.max'   => 'Import file must not exceed 10MB.',
        ];
    }
}