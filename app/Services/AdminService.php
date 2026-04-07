<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AdminService
{
    public function __construct(
        private readonly TenantManager $tenantManager
    ) {}

    // ── Merchant management ───────────────────────────────────────────────────

    public function getMerchants(array $filters = []): LengthAwarePaginator
    {
        $query = User::with('tenant')
            ->where('role', Role::MERCHANT->value)
            ->orderBy('created_at', 'desc');

        if (isset($filters['status'])) {
            $query->where('merchant_status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'ilike', '%' . $filters['search'] . '%')
                  ->orWhere('email', 'ilike', '%' . $filters['search'] . '%');
            });
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    public function approveMerchant(User $merchant): User
    {
        return DB::transaction(function () use ($merchant) {
            $merchant->update(['merchant_status' => 'approved']);
            $merchant->tenant->update(['status' => 'approved']);

            $this->tenantManager->createSchema($merchant->tenant);

            return $merchant->fresh(['tenant']);
        });
    }

    public function rejectMerchant(User $merchant): User
    {
        $merchant->update(['merchant_status' => 'rejected']);
        $merchant->tenant->update(['status' => 'rejected']);

        return $merchant->fresh(['tenant']);
    }

    // ── Cross-tenant order listing ────────────────────────────────────────────

    public function getAllOrders(array $filters = []): array
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $page    = max(1, (int) ($filters['page'] ?? 1));

        // FIX: always return a valid paginated shape, even with zero tenants
        $empty = [
            'data'         => [],
            'total'        => 0,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => 1,
        ];

        $approvedTenants = Tenant::where('status', 'approved')->get();

        if ($approvedTenants->isEmpty()) {
            return $empty;
        }

        $queries  = [];
        $bindings = [];

        foreach ($approvedTenants as $tenant) {
            $schema       = $tenant->schema_name;
            $whereClause  = '1=1';
            $qBindings    = [];

            if (isset($filters['status'])) {
                $whereClause .= ' AND o.status = ?';
                $qBindings[]  = $filters['status'];
            }

            if (isset($filters['date_from'])) {
                $whereClause .= ' AND o.created_at >= ?';
                $qBindings[]  = $filters['date_from'];
            }

            if (isset($filters['date_to'])) {
                $whereClause .= ' AND o.created_at <= ?';
                $qBindings[]  = $filters['date_to'];
            }

            $queries[] = "
                SELECT
                    o.id,
                    o.user_id,
                    o.status,
                    o.total_amount,
                    o.created_at,
                    '{$tenant->id}'   AS tenant_id,
                    '{$tenant->name}' AS merchant_name,
                    '{$schema}'       AS schema_name
                FROM \"{$schema}\".orders o
                WHERE {$whereClause}
            ";

            $bindings = array_merge($bindings, $qBindings);
        }

        $unionSql = implode(' UNION ALL ', $queries);

        // Wrap in outer query for merchant filter + ordering
        if (isset($filters['merchant_id'])) {
            $outerSql   = "SELECT * FROM ({$unionSql}) AS all_orders WHERE tenant_id = ? ORDER BY created_at DESC";
            $bindings[] = $filters['merchant_id'];
        } else {
            $outerSql = "SELECT * FROM ({$unionSql}) AS all_orders ORDER BY created_at DESC";
        }

        // Total count — use a fresh binding copy
        $total = (int) DB::selectOne(
            "SELECT COUNT(*) AS total FROM ({$outerSql}) AS counted",
            $bindings
        )->total;

        if ($total === 0) {
            return $empty;
        }

        $offset = ($page - 1) * $perPage;
        $rows   = DB::select($outerSql . " LIMIT {$perPage} OFFSET {$offset}", $bindings);

        // Hydrate customer data from public schema
        $userIds = array_unique(array_column($rows, 'user_id'));
        $users   = User::whereIn('id', $userIds)->get()->keyBy('id');

        $data = collect($rows)->map(function ($row) use ($users) {
            $user = $users->get($row->user_id);
            return [
                'id'            => $row->id,
                'status'        => $row->status,
                'total_amount'  => (float) $row->total_amount,
                'created_at'    => $row->created_at,
                'merchant_id'   => $row->tenant_id,
                'merchant_name' => $row->merchant_name,
                'schema_name'   => $row->schema_name,
                'customer'      => $user ? [
                    'id'    => $user->id,
                    'name'  => $user->name,
                    'email' => $user->email,
                ] : null,
            ];
        });

        return [
            'data'         => $data,
            'total'        => $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $perPage),
        ];
    }

    public function getOrderDetail(string $schemaName, int $orderId): ?array
    {
        $this->tenantManager->setSearchPathOnly($schemaName);

        $order = Order::with('items.product')->find($orderId);

        $this->tenantManager->resetToPublic();

        if (! $order) return null;

        $user = User::find($order->user_id);

        return compact('order', 'user');
    }
}