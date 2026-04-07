<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class TenantManager
{
    private ?Tenant $currentTenant = null;

    public function createSchema(Tenant $tenant): void
    {
        $schema = $tenant->schema_name;
        $this->validateSchemaName($schema);

        DB::statement("CREATE SCHEMA IF NOT EXISTS \"{$schema}\"");
        $this->setSearchPath($schema);

        Artisan::call('migrate', [
            '--path'  => 'database/migrations/tenant',
            '--force' => true,
        ]);

        $this->setSearchPath('public');
    }

    public function dropSchema(Tenant $tenant): void
    {
        $schema = $tenant->schema_name;
        $this->validateSchemaName($schema);
        DB::statement("DROP SCHEMA IF EXISTS \"{$schema}\" CASCADE");
    }

    public function setTenant(Tenant $tenant): void
    {
        $this->currentTenant = $tenant;
        $this->setSearchPath($tenant->schema_name);
    }

    
    public function setSearchPathOnly(string $schemaName): void
    {
        $this->validateSchemaName($schemaName);
        $this->setSearchPath($schemaName);
    }

    public function resetToPublic(): void
    {
        $this->currentTenant = null;
        $this->setSearchPath('public');
    }

    public function getCurrentTenant(): ?Tenant { return $this->currentTenant; }
    public function hasTenant(): bool           { return $this->currentTenant !== null; }

    public static function schemaNameFor(int $tenantId): string
    {
        return "tenant_{$tenantId}";
    }

    private function setSearchPath(string $schema): void
    {
        DB::statement("SET search_path TO \"{$schema}\", public");
    }

    private function validateSchemaName(string $name): void
    {
        if (! preg_match('/^[a-z0-9_]+$/', $name)) {
            throw new \InvalidArgumentException("Invalid schema name: [{$name}]");
        }
    }
}