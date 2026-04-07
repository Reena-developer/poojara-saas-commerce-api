<?php

namespace Tests\Unit;

use App\Enums\Role;
use PHPUnit\Framework\TestCase;

class RoleEnumTest extends TestCase
{
    public function test_values_returns_all_three_roles(): void
    {
        $values = Role::values();
        $this->assertCount(3, $values);
        $this->assertContains('admin',    $values);
        $this->assertContains('merchant', $values);
        $this->assertContains('customer', $values);
    }

    public function test_public_roles_excludes_admin(): void
    {
        $public = Role::publicRoles();
        $this->assertContains('merchant', $public);
        $this->assertContains('customer', $public);
        $this->assertNotContains('admin', $public);
    }

    public function test_enum_string_values_are_correct(): void
    {
        $this->assertSame('admin',    Role::ADMIN->value);
        $this->assertSame('merchant', Role::MERCHANT->value);
        $this->assertSame('customer', Role::CUSTOMER->value);
    }
}