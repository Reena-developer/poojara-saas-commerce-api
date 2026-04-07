<?php

namespace Tests\Feature\Api\V1\Admin;

use App\Enums\Role;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class AdminTest extends TestCase
{
    // ── Merchant listing ──────────────────────────────────────────────────────

    public function test_admin_can_list_merchants(): void
    {
        $this->createMerchant('pending');

        $res = $this->asAdmin()->jsonV1('GET', '/admin/merchants');

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'pagination']);
    }

    public function test_admin_can_filter_merchants_by_status(): void
    {
        $this->createMerchant('pending');
        $this->createMerchant('approved');

        $res = $this->asAdmin()->jsonV1('GET', '/admin/merchants?status=pending');

        $res->assertStatus(200);
        $this->assertCount(1, $res->json('data'));
    }

    public function test_customer_cannot_access_admin_merchants(): void
    {
        $this->asCustomer()
            ->jsonV1('GET', '/admin/merchants')
            ->assertStatus(403);
    }

    // ── Merchant approval ─────────────────────────────────────────────────────

    public function test_admin_can_approve_merchant(): void
    {
        $merchant = $this->createMerchant('pending');

        $res = $this->asAdmin()
            ->jsonV1('PATCH', "/admin/merchants/{$merchant->id}/approve");

        $res->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('users', [
            'id'              => $merchant->id,
            'merchant_status' => 'approved',
        ]);

        $this->assertDatabaseHas('tenants', [
            'id'     => $merchant->tenant_id,
            'status' => 'approved',
        ]);
    }

    public function test_cannot_approve_nonexistent_merchant(): void
    {
        $this->asAdmin()
            ->jsonV1('PATCH', '/admin/merchants/99999/approve')
            ->assertStatus(404);
    }

    public function test_cannot_approve_already_approved_merchant(): void
    {
        $merchant = $this->createMerchant('approved');

        $this->asAdmin()
            ->jsonV1('PATCH', "/admin/merchants/{$merchant->id}/approve")
            ->assertStatus(422);
    }

    // ── Merchant rejection ────────────────────────────────────────────────────

    public function test_admin_can_reject_merchant(): void
    {
        $merchant = $this->createMerchant('pending');

        $res = $this->asAdmin()
            ->jsonV1('PATCH', "/admin/merchants/{$merchant->id}/reject");

        $res->assertStatus(200);

        $this->assertDatabaseHas('users', [
            'id'              => $merchant->id,
            'merchant_status' => 'rejected',
        ]);
    }

    // ── Orders ────────────────────────────────────────────────────────────────

    public function test_admin_can_list_orders(): void
    {
        // No approved tenants = empty but valid response
        $res = $this->asAdmin()->jsonV1('GET', '/admin/orders');

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'pagination']);
    }

    public function test_admin_order_list_filters_by_status(): void
    {
        $res = $this->asAdmin()->jsonV1('GET', '/admin/orders?status=placed');

        $res->assertStatus(200);
    }

    public function test_admin_order_list_filters_by_date_range(): void
    {
        $res = $this->asAdmin()->jsonV1('GET', '/admin/orders?date_from=2024-01-01&date_to=2025-12-31');

        $res->assertStatus(200);
    }
}