<?php

namespace App\Http\Requests\Api\V1\Auth;

use App\Enums\Role;
use App\Http\Requests\Api\BaseRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends BaseRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255', 'unique:users,email'],
            'password'      => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()],
            'role'          => ['required', 'string', 'in:' . implode(',', Role::publicRoles())],
            'phone'         => ['nullable', 'string', 'max:20'],
            'business_name' => ['required_if:role,' . Role::MERCHANT->value, 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'role.in'                   => 'Role must be customer or merchant.',
            'business_name.required_if' => 'Business name is required for merchant accounts.',
        ];
    }

    public function validated($key = null, $default = null): array
    {
        $data = parent::validated($key, $default);

        if ($data['role'] !== Role::MERCHANT->value) {
            unset($data['business_name']);
        }

        return $data;
    }
}