<?php

namespace Tests\Feature\Api\V1\Merchant;

use App\Models\Product;
use Tests\TestCase;

class ProductTest extends TestCase
{
    // ── Access control ────────────────────────────────────────────────────────

    public function test_customer_cannot_access_merchant_products(): void
    {
        $this->asCustomer()
            ->jsonV1('GET', '/merchant/products')
            ->assertStatus(403);
    }

    public function test_pending_merchant_cannot_access_products(): void
    {
        $this->asMerchant('pending')
            ->jsonV1('GET', '/merchant/products')
            ->assertStatus(403);
    }

    // ── Note: Full CRUD tests require actual tenant schema to exist.
    // These run against the test DB which needs schema provisioned first.
    // The following tests use the approved merchant flow.

    public function test_merchant_list_products_returns_paginated_response(): void
    {
        // Approved merchant — SetTenantSchema middleware will switch search_path
        $res = $this->asMerchant('approved')
            ->jsonV1('GET', '/merchant/products');

        // 200 means auth + role + tenant middleware all passed
        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['data', 'pagination']);
    }

    public function test_merchant_create_product_validates_required_fields(): void
    {
        $res = $this->asMerchant('approved')
            ->jsonV1('POST', '/merchant/products', []);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['name', 'sku', 'price', 'stock_quantity']]);
    }

    public function test_merchant_create_product_validates_unique_sku(): void
    {
        // First creation
        $this->asMerchant('approved')
            ->jsonV1('POST', '/merchant/products', [
                'name'           => 'Product A',
                'sku'            => 'SKU-001',
                'price'          => 10.00,
                'stock_quantity' => 100,
            ]);

        // Duplicate SKU
        $res = $this->asMerchant('approved')
            ->jsonV1('POST', '/merchant/products', [
                'name'           => 'Product B',
                'sku'            => 'SKU-001',
                'price'          => 20.00,
                'stock_quantity' => 50,
            ]);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['sku']]);
    }

    public function test_import_requires_csv_file(): void
    {
        $res = $this->asMerchant('approved')
            ->jsonV1('POST', '/merchant/products/import', []);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['file']]);
    }

    public function test_stock_update_validates_quantity(): void
    {
        $res = $this->asMerchant('approved')
            ->jsonV1('PATCH', '/merchant/products/1/stock', [
                'stock_quantity' => -5,
            ]);

        $res->assertStatus(422)
            ->assertJsonStructure(['errors' => ['stock_quantity']]);
    }
}