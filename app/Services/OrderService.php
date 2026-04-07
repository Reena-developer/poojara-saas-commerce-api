<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        private readonly TenantManager $tenantManager
    ) {}

    /**
     * Place an order against a specific merchant's schema.
     *
     * Concurrency strategy:
     *   - Open a DB transaction
     *   - Lock each product row with lockForUpdate()
     *   - Validate stock after acquiring the lock
     *   - Decrement stock and create order atomically
     *   - Commit — locks released
     *
     * Two simultaneous requests for the same product will queue at the DB level.
     * The second request waits for the first to commit before it can read stock,
     * preventing any possibility of overselling.
     */
    public function placeOrder(int $userId, array $data): Order
    {
        $tenant = Tenant::findOrFail($data['tenant_id']);

        if (! $tenant->isApproved()) {
            throw new \RuntimeException('This merchant is not available.');
        }

        // Switch to merchant schema
        $this->tenantManager->setTenant($tenant);

        try {
            return DB::transaction(function () use ($userId, $data) {
                $productIds = array_column($data['items'], 'product_id');
                $quantities = array_column($data['items'], 'quantity', 'product_id');

                // Lock all product rows in a single query — prevents deadlocks
                // by always locking in the same order (ascending product ID)
                $products = Product::whereIn('id', $productIds)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                // Validate all products exist and have sufficient stock
                foreach ($data['items'] as $item) {
                    $product = $products->get($item['product_id']);

                    if (! $product) {
                        throw new \RuntimeException(
                            "Product ID {$item['product_id']} not found or inactive."
                        );
                    }

                    if (! $product->hasStock($item['quantity'])) {
                        throw new \RuntimeException(
                            "Insufficient stock for \"{$product->name}\". " .
                            "Requested: {$item['quantity']}, Available: {$product->stock_quantity}."
                        );
                    }
                }

                // Calculate total
                $totalAmount = 0;
                foreach ($data['items'] as $item) {
                    $totalAmount += $products->get($item['product_id'])->price * $item['quantity'];
                }

                // Create the order
                $order = Order::create([
                    'user_id'      => $userId,
                    'status'       => 'placed',
                    'total_amount' => $totalAmount,
                    'notes'        => $data['notes'] ?? null,
                ]);

                // Create order items and decrement stock
                foreach ($data['items'] as $item) {
                    $product  = $products->get($item['product_id']);
                    $subtotal = $product->price * $item['quantity'];

                    $order->items()->create([
                        'product_id' => $product->id,
                        'quantity'   => $item['quantity'],
                        'unit_price' => $product->price,
                        'subtotal'   => $subtotal,
                    ]);

                    // Decrement stock — safe because we hold the row lock
                    $product->decrementStock($item['quantity']);
                }

                return $order->load('items.product');
            });
        } finally {
            // Always reset schema after operation
            $this->tenantManager->resetToPublic();
        }
    }

    /**
     * Get paginated orders for a customer across all merchant schemas.
     * Customers can see all their orders regardless of which merchant they're from.
     */
    public function getCustomerOrders(int $userId, array $filters = []): array
    {
        $approvedTenants = Tenant::where('status', 'approved')->get();

        if ($approvedTenants->isEmpty()) {
            return ['data' => [], 'total' => 0, 'per_page' => 15, 'current_page' => 1, 'last_page' => 1];
        }

        $queries  = [];
        $bindings = [];

        foreach ($approvedTenants as $tenant) {
            $schema     = $tenant->schema_name;
            $queries[]  = "
                SELECT o.*, '{$tenant->id}' AS tenant_id, '{$tenant->name}' AS merchant_name, '{$schema}' AS schema_name
                FROM \"{$schema}\".orders o
                WHERE o.user_id = ?
            ";
            $bindings[] = $userId;
        }

        $unionSql = 'SELECT * FROM (' . implode(' UNION ALL ', $queries) . ') AS all_orders';

        if (isset($filters['status'])) {
            $unionSql  .= ' WHERE status = ?';
            $bindings[] = $filters['status'];
        }

        $unionSql .= ' ORDER BY created_at DESC';

        $perPage = $filters['per_page'] ?? 15;
        $page    = $filters['page'] ?? 1;
        $offset  = ($page - 1) * $perPage;
        $total   = DB::selectOne("SELECT COUNT(*) as total FROM ({$unionSql}) AS c", $bindings)->total;
        $rows    = DB::select($unionSql . " LIMIT {$perPage} OFFSET {$offset}", $bindings);

        return [
            'data'         => collect($rows)->map(fn ($r) => (array) $r),
            'total'        => (int) $total,
            'per_page'     => $perPage,
            'current_page' => $page,
            'last_page'    => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Get a single order detail from the correct tenant schema.
     */
    public function getOrderDetail(string $schemaName, int $orderId, int $userId): ?Order
    {
        $this->tenantManager->setSearchPathOnly($schemaName);

        $order = Order::with('items.product')
            ->where('id', $orderId)
            ->where('user_id', $userId) // customers can only see their own orders
            ->first();

        $this->tenantManager->resetToPublic();

        return $order;
    }
}