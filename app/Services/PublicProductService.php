<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PublicProductService
{
    private const TTL = 300;

    public function browse(array $filters = []): array
    {
        $cacheKey = $this->browseCacheKey($filters);
        return Cache::remember($cacheKey, self::TTL, fn () => $this->runBrowseQuery($filters));
    }

    private function runBrowseQuery(array $filters): array
    {
        $approvedTenants = Tenant::where('status', 'approved')->get()
            ->filter(fn ($t) => $this->schemaExists($t->schema_name))
            ->values();

        if ($approvedTenants->isEmpty()) {
            return $this->emptyPage($filters);
        }

        $queries  = [];
        $bindings = [];

        foreach ($approvedTenants as $tenant) {
            $schema      = $tenant->schema_name;
            $whereClause = "p.status = 'active' AND p.deleted_at IS NULL";
            $qBindings   = [];

            if (isset($filters['search'])) {
                $whereClause .= " AND (p.name ILIKE ? OR p.sku ILIKE ?)";
                $qBindings[]  = '%' . $filters['search'] . '%';
                $qBindings[]  = '%' . $filters['search'] . '%';
            }

            if (isset($filters['min_price'])) {
                $whereClause .= ' AND p.price >= ?';
                $qBindings[]  = $filters['min_price'];
            }

            if (isset($filters['max_price'])) {
                $whereClause .= ' AND p.price <= ?';
                $qBindings[]  = $filters['max_price'];
            }

            $queries[] = "
                SELECT
                    p.id, p.name, p.sku, p.description, p.price,
                    p.stock_quantity, p.status, p.created_at,
                    '{$tenant->id}'   AS merchant_id,
                    '{$tenant->name}' AS merchant_name,
                    '{$schema}'       AS schema_name,
                    (
                        SELECT pi.path FROM \"{$schema}\".product_images pi
                        WHERE pi.product_id = p.id AND pi.is_primary = true
                        LIMIT 1
                    ) AS primary_image
                FROM \"{$schema}\".products p
                WHERE {$whereClause}
            ";

            $bindings = array_merge($bindings, $qBindings);
        }

        if (empty($queries)) {
            return $this->emptyPage($filters);
        }

        if (isset($filters['merchant_id'])) {
            $outerSql   = 'SELECT * FROM (' . implode(' UNION ALL ', $queries) . ') AS all_products WHERE merchant_id = ?';
            $bindings[] = $filters['merchant_id'];
        } else {
            $outerSql = 'SELECT * FROM (' . implode(' UNION ALL ', $queries) . ') AS all_products';
        }

        $sortBy  = in_array($filters['sort_by'] ?? '', ['price', 'name', 'created_at']) ? $filters['sort_by'] : 'created_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $outerSql .= " ORDER BY {$sortBy} {$sortDir}";

        $perPage = min((int) ($filters['per_page'] ?? 15), 100);
        $page    = max((int) ($filters['page'] ?? 1), 1);
        $offset  = ($page - 1) * $perPage;

        $total = (int) DB::selectOne("SELECT COUNT(*) AS total FROM ({$outerSql}) AS counted", $bindings)->total;
        $rows  = DB::select($outerSql . " LIMIT {$perPage} OFFSET {$offset}", $bindings);

        $data = collect($rows)->map(fn ($row) => [
            'id'             => $row->id,
            'name'           => $row->name,
            'sku'            => $row->sku,
            'description'    => $row->description,
            'price'          => (float) $row->price,
            'stock_quantity' => (int) $row->stock_quantity,
            'status'         => $row->status,
            'primary_image'  => $row->primary_image ? asset('storage/' . $row->primary_image) : null,
            'merchant_id'    => $row->merchant_id,
            'merchant_name'  => $row->merchant_name,
            'schema_name'    => $row->schema_name,
            'created_at'     => $row->created_at,
        ])->values()->all();

        return [
            'data'         => $data,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $perPage),
        ];
    }

    public function getProduct(string $schemaName, int $productId): ?array
    {
        if (! $this->schemaExists($schemaName)) {
            return null;
        }

        $cacheKey = "public-product:{$schemaName}:{$productId}";

        return Cache::remember($cacheKey, self::TTL, function () use ($schemaName, $productId) {
            $tenant = Tenant::where('schema_name', $schemaName)
                ->where('status', 'approved')
                ->first();

            if (! $tenant) return null;

            $row = DB::selectOne("
                SELECT p.*, pi.path AS primary_image_path
                FROM \"{$schemaName}\".products p
                LEFT JOIN \"{$schemaName}\".product_images pi
                    ON pi.product_id = p.id AND pi.is_primary = true
                WHERE p.id = ? AND p.status = 'active' AND p.deleted_at IS NULL
            ", [$productId]);

            if (! $row) return null;

            return [
                'id'             => $row->id,
                'name'           => $row->name,
                'sku'            => $row->sku,
                'description'    => $row->description,
                'price'          => (float) $row->price,
                'stock_quantity' => (int) $row->stock_quantity,
                'status'         => $row->status,
                'primary_image'  => $row->primary_image_path ? asset('storage/' . $row->primary_image_path) : null,
                'merchant_id'    => $tenant->id,
                'merchant_name'  => $tenant->name,
                'schema_name'    => $schemaName,
                'created_at'     => $row->created_at,
            ];
        });
    }

    public static function invalidateForSchema(string $schemaName): void
    {
        Cache::put("public-products:version:{$schemaName}", now()->timestamp, 3600);
    }

    
    private function schemaExists(string $schemaName): bool
    {
        $result = DB::selectOne(
            "SELECT schema_name FROM information_schema.schemata WHERE schema_name = ?",
            [$schemaName]
        );

        return $result !== null;
    }

    private function browseCacheKey(array $filters): string
    {
        $globalVersion = Cache::get('public-products:version', 0);
        return 'public-products:' . $globalVersion . ':' . md5(serialize($filters));
    }

    private function emptyPage(array $filters): array
    {
        return [
            'data'         => [],
            'total'        => 0,
            'per_page'     => (int) ($filters['per_page'] ?? 15),
            'current_page' => (int) ($filters['page'] ?? 1),
            'last_page'    => 1,
        ];
    }
}