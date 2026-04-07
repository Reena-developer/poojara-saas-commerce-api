<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthService
{
    public function __construct(
        private readonly TenantManager $tenantManager
    ) {}

    public function register(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $user = $data['role'] === Role::MERCHANT->value
                ? $this->registerMerchant($data)
                : $this->registerCustomer($data);

            $user->assignRole($data['role']);

            $token = $user->createToken('api-token')->plainTextToken;

            return compact('user', 'token');
        });
    }

    private function registerMerchant(array $data): User
    {
        $tenant = Tenant::create([
            'name'        => $data['business_name'],
            'schema_name' => '',
            'status'      => 'pending',
        ]);

        $tenant->update([
            'schema_name' => TenantManager::schemaNameFor($tenant->id),
        ]);

        return User::create([
            'name'            => $data['name'],
            'email'           => $data['email'],
            'password'        => $data['password'],
            'role'            => Role::MERCHANT->value,
            'tenant_id'       => $tenant->id,
            'merchant_status' => 'pending',
            'phone'           => $data['phone'] ?? null,
        ]);
    }

    private function registerCustomer(array $data): User
    {
        return User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => $data['password'],
            'role'     => Role::CUSTOMER->value,
            'phone'    => $data['phone'] ?? null,
        ]);
    }

    public function login(array $credentials): ?array
    {
        if (! Auth::attempt($credentials)) {
            return null;
        }

    
        $user = Auth::user();
        $user->tokens()->delete();

        $token = $user->createToken('api-token')->plainTextToken;

        return compact('user', 'token');
    }
}