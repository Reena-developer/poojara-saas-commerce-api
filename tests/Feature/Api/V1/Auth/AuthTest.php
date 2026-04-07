<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    // =========================================================================
    // REGISTER — Customer
    // =========================================================================

    public function test_customer_can_register(): void
    {
        $res = $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'Jane Customer',
            'email'                 => 'jane@test.com',
            'password'              => 'Test@1234',
            'password_confirmation' => 'Test@1234',
            'role'                  => 'customer',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->assertDatabaseHas('users', ['email' => 'jane@test.com', 'role' => 'customer']);
    }

    public function test_registered_customer_gets_spatie_role(): void
    {
        $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'Jane Customer',
            'email'                 => 'jane@test.com',
            'password'              => 'Test@1234',
            'password_confirmation' => 'Test@1234',
            'role'                  => 'customer',
        ]);

        $user = User::where('email', 'jane@test.com')->first();
        $this->assertTrue($user->hasRole(Role::CUSTOMER->value));
    }

    // =========================================================================
    // REGISTER — Merchant
    // =========================================================================

    public function test_merchant_can_register_with_pending_status(): void
    {
        $res = $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'John Merchant',
            'email'                 => 'john@test.com',
            'password'              => 'Test@1234',
            'password_confirmation' => 'Test@1234',
            'role'                  => 'merchant',
            'business_name'         => 'John Store',
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.user.role', 'merchant')
            ->assertJsonPath('data.user.merchant_status', 'pending');

        $this->assertDatabaseHas('tenants', ['name' => 'John Store', 'status' => 'pending']);
    }

    public function test_merchant_register_requires_business_name(): void
    {
        $res = $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'John Merchant',
            'email'                 => 'john@test.com',
            'password'              => 'Test@1234',
            'password_confirmation' => 'Test@1234',
            'role'                  => 'merchant',
        ]);

        $res->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['business_name']]);
    }

    // =========================================================================
    // REGISTER — Validation
    // =========================================================================

    public function test_register_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@test.com']);

        $res = $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'Another',
            'email'                 => 'taken@test.com',
            'password'              => 'Test@1234',
            'password_confirmation' => 'Test@1234',
            'role'                  => 'customer',
        ]);

        $res->assertStatus(422)->assertJsonStructure(['errors' => ['email']]);
    }

    public function test_register_rejects_admin_role(): void
    {
        $res = $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'Fake Admin',
            'email'                 => 'fake@test.com',
            'password'              => 'Test@1234',
            'password_confirmation' => 'Test@1234',
            'role'                  => 'admin',
        ]);

        $res->assertStatus(422)->assertJsonStructure(['errors' => ['role']]);
    }

    public function test_register_fails_with_weak_password(): void
    {
        $res = $this->jsonV1('POST', '/auth/register', [
            'name'                  => 'Test',
            'email'                 => 'test@test.com',
            'password'              => 'weak',
            'password_confirmation' => 'weak',
            'role'                  => 'customer',
        ]);

        $res->assertStatus(422)->assertJsonStructure(['errors' => ['password']]);
    }

    // =========================================================================
    // LOGIN
    // =========================================================================

    public function test_user_can_login(): void
    {
        $user = User::factory()->create(['email' => 'login@test.com', 'role' => 'customer']);
        $user->assignRole('customer');

        $res = $this->jsonV1('POST', '/auth/login', [
            'email'    => 'login@test.com',
            'password' => 'Test@1234',
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Login successful.')
            ->assertJsonStructure(['data' => ['user', 'token']]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['email' => 'login@test.com']);
        $user->assignRole('customer');

        $res = $this->jsonV1('POST', '/auth/login', [
            'email'    => 'login@test.com',
            'password' => 'WrongPass!',
        ]);

        $res->assertStatus(401)->assertJsonPath('success', false);
    }

    public function test_login_fails_with_missing_fields(): void
    {
        $res = $this->jsonV1('POST', '/auth/login', []);
        $res->assertStatus(422)->assertJsonStructure(['errors' => ['email', 'password']]);
    }

    public function test_login_revokes_previous_tokens(): void
    {
        $user = User::factory()->create(['email' => 'revoke@test.com']);
        $user->assignRole('customer');
        $user->createToken('old-token');

        $this->jsonV1('POST', '/auth/login', [
            'email'    => 'revoke@test.com',
            'password' => 'Test@1234',
        ]);

        $this->assertCount(1, $user->fresh()->tokens);
    }

    // =========================================================================
    // LOGOUT — FIX: use withToken() so currentAccessToken() is not null
    // =========================================================================

    public function test_authenticated_user_can_logout(): void
    {
        $user  = $this->createCustomer();
        $token = $user->createToken('api-token')->plainTextToken;

        $res = $this->withToken($token)
            ->jsonV1('POST', '/auth/logout');

        $res->assertStatus(200)->assertJsonPath('success', true);
        $this->assertCount(0, $user->fresh()->tokens);
    }

    public function test_unauthenticated_user_cannot_logout(): void
    {
        $this->jsonV1('POST', '/auth/logout')->assertStatus(401);
    }

    // =========================================================================
    // ME
    // =========================================================================

    public function test_me_returns_current_user(): void
    {
        $user = $this->createCustomer();

        $res = $this->actingAs($user, 'sanctum')
            ->jsonV1('GET', '/auth/me');

        $res->assertStatus(200)
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonPath('data.user.role', 'customer');
    }

    public function test_me_includes_tenant_for_merchant(): void
    {
        $tenant   = Tenant::factory()->create(['name' => 'My Store']);
        $merchant = $this->createUser([
            'role'            => Role::MERCHANT->value,
            'tenant_id'       => $tenant->id,
            'merchant_status' => 'approved',
        ]);

        $res = $this->actingAs($merchant, 'sanctum')
            ->jsonV1('GET', '/auth/me');

        $res->assertStatus(200)
            ->assertJsonPath('data.user.role', 'merchant')
            ->assertJsonPath('data.user.tenant.name', 'My Store');
    }

    public function test_me_fails_without_token(): void
    {
        $this->jsonV1('GET', '/auth/me')->assertStatus(401);
    }

    // =========================================================================
    // ROLE GATING — FIX: ping routes removed, use real endpoints
    // =========================================================================

    public function test_admin_route_blocked_for_customer(): void
    {
        $this->asCustomer()
            ->jsonV1('GET', '/admin/merchants')
            ->assertStatus(403);
    }

    public function test_admin_route_blocked_for_merchant(): void
    {
        // Use withToken so merchant middleware doesn't also need tenant schema
        $merchant = $this->createMerchant('approved');
        $token    = $merchant->createToken('api-token')->plainTextToken;

        $this->withToken($token)
            ->jsonV1('GET', '/admin/merchants')
            ->assertStatus(403);
    }

    public function test_admin_route_accessible_by_admin(): void
    {
        $this->asAdmin()
            ->jsonV1('GET', '/admin/merchants')
            ->assertStatus(200);
    }

    public function test_merchant_route_blocked_for_customer(): void
    {
        $this->asCustomer()
            ->jsonV1('GET', '/merchant/products')
            ->assertStatus(403);
    }
}