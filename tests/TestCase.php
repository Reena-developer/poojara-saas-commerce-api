<?php

namespace Tests;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\Models\Role as SpatieRole;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    protected function seedRoles(): void
    {
        foreach (Role::values() as $role) {
            SpatieRole::firstOrCreate([
                'name'       => $role,
                'guard_name' => 'web',
            ]);
        }
    }

    // ── User creation ─────────────────────────────────────────────────────────

    protected function createUser(array $overrides = []): User
    {
        $role = $overrides['role'] ?? Role::CUSTOMER->value;
        $user = User::factory()->create(array_merge(['role' => $role], $overrides));
        $user->assignRole($role);
        return $user;
    }

    protected function createAdmin(): User
    {
        return $this->createUser(['role' => Role::ADMIN->value]);
    }

    protected function createCustomer(): User
    {
        return $this->createUser(['role' => Role::CUSTOMER->value]);
    }

    protected function createMerchant(string $status = 'pending'): User
    {
        $tenant = Tenant::factory()->create(['status' => $status]);

        return $this->createUser([
            'role'            => Role::MERCHANT->value,
            'tenant_id'       => $tenant->id,
            'merchant_status' => $status,
        ]);
    }

    // ── Auth helpers — use real Sanctum tokens ────────────────────────────────
    //
    // WHY: actingAs($user, 'sanctum') bypasses token creation entirely.
    // Any controller that calls $request->user()->currentAccessToken() gets
    // null and throws a 500. Using withToken() issues a real personal access
    // token via Sanctum so currentAccessToken() always resolves correctly.

    protected function asAdmin(): static
    {
        $user  = $this->createAdmin();
        $token = $user->createToken('test-token')->plainTextToken;
        return $this->withToken($token);
    }

    protected function asCustomer(): static
    {
        $user  = $this->createCustomer();
        $token = $user->createToken('test-token')->plainTextToken;
        return $this->withToken($token);
    }

    protected function asMerchant(string $status = 'approved'): static
    {
        $user  = $this->createMerchant($status);
        $token = $user->createToken('test-token')->plainTextToken;
        return $this->withToken($token);
    }

    // ── Request helper ────────────────────────────────────────────────────────

    protected function jsonV1(string $method, string $uri, array $data = [])
    {
        return $this->json($method, "/api/v1{$uri}", $data);
    }
}