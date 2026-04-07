<?php

namespace Tests\Feature\Api\V1\Customer;

use Tests\TestCase;

class OrderTest extends TestCase
{
    // ── Access control ────────────────────────────────────────────────────────

    public function test_unauthenticated_cannot_place_order(): void
    {
        $this->jsonV1('POST', '/customer/orders', [
            'tenant_id' => 1,
            'items'     => [['product_id' => 1, 'quantity' => 1]],
        ])->assertStatus(401);
    }

    public function test_merchant_cannot_place_order(): void
    {
        $this->asMerchant('approved')
            ->jsonV1('POST', '/customer/orders', [
                'tenant_id' => 1,
                'items'     => [['product_id' => 1, 'quantity' => 1]],
            ])->assertStatus(403);
    }

    // ── Validation ────────────────────────────────────────────────────────────

    public function test_place_order_requires_tenant_id(): void
    {
        $res = $this->asCustomer()
            ->jsonV1('POST', '/customer/orders', [
                'items' => [['product_id' => 1, 'quantity' => 1]],
            ]);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['tenant_id']]);
    }

    public function test_place_order_requires_items(): void
    {
        $res = $this->asCustomer()
            ->jsonV1('POST', '/customer/orders', [
                'tenant_id' => 1,
                'items'     => [],
            ]);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['items']]);
    }

    public function test_place_order_validates_item_quantity(): void
    {
        $res = $this->asCustomer()
            ->jsonV1('POST', '/customer/orders', [
                'tenant_id' => 1,
                'items'     => [['product_id' => 1, 'quantity' => 0]],
            ]);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['items.0.quantity']]);
    }

    // ── Order listing ─────────────────────────────────────────────────────────

    public function test_customer_can_list_their_orders(): void
    {
        $res = $this->asCustomer()
            ->jsonV1('GET', '/customer/orders');

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'pagination']);
    }

    public function test_admin_cannot_access_customer_orders_endpoint(): void
    {
        $this->asAdmin()
            ->jsonV1('GET', '/customer/orders')
            ->assertStatus(403);
    }

    // ── Public product browsing ───────────────────────────────────────────────

    public function test_public_products_accessible_without_auth(): void
    {
        $res = $this->jsonV1('GET', '/products');

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'pagination']);
    }

    public function test_public_products_supports_search_filter(): void
    {
        $res = $this->jsonV1('GET', '/products?search=test');
        $res->assertStatus(200);
    }

    public function test_public_product_detail_requires_schema_name(): void
    {
        $res = $this->jsonV1('GET', '/products/1');
        $res->assertStatus(422);
    }
}