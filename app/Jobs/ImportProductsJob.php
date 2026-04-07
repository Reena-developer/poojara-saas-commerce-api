<?php

namespace App\Jobs;

use App\Models\Product;
use App\Models\Tenant;
use App\Services\PublicProductService;
use App\Services\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ImportProductsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 300;

    public function __construct(
        private readonly int    $tenantId,
        private readonly string $filePath,
        private readonly int    $userId,
    ) {}

    public function handle(TenantManager $tenantManager): void
    {
        $tenant = Tenant::findOrFail($this->tenantId);

        $tenantManager->setTenant($tenant);

        try {
            $imported = $this->processFile();

            // Invalidate merchant product cache
            Cache::tags(["products:{$tenant->schema_name}"])->flush();

            // Invalidate public browse cache so new products appear immediately
            PublicProductService::invalidateForSchema($tenant->schema_name);

            Log::info("ImportProductsJob completed", [
                'tenant_id' => $this->tenantId,
                'imported'  => $imported,
            ]);

        } finally {
            $tenantManager->resetToPublic();
            Storage::delete($this->filePath);
        }
    }

    private function processFile(): int
    {
        $fullPath = Storage::path($this->filePath);
        $handle   = fopen($fullPath, 'r');

        if (! $handle) {
            throw new \RuntimeException("Cannot open import file: {$this->filePath}");
        }

        $headers  = fgetcsv($handle);
        if (! $headers) {
            fclose($handle);
            throw new \RuntimeException('CSV file is empty or has no headers.');
        }

        $headers  = array_map('trim', array_map('strtolower', $headers));
        $required = ['name', 'sku', 'price', 'stock_quantity'];
        $missing  = array_diff($required, $headers);

        if (! empty($missing)) {
            fclose($handle);
            throw new \RuntimeException('CSV missing required columns: ' . implode(', ', $missing));
        }

        $imported  = 0;
        $chunk     = [];
        $chunkSize = 50;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($headers, array_pad($row, count($headers), null));

            if (empty($data['name']) || empty($data['sku'])) continue;
            if (Product::where('sku', trim($data['sku']))->exists()) continue;

            $chunk[] = [
                'name'           => trim($data['name']),
                'sku'            => trim($data['sku']),
                'description'    => trim($data['description'] ?? ''),
                'price'          => is_numeric($data['price']) ? (float) $data['price'] : 0,
                'stock_quantity' => is_numeric($data['stock_quantity']) ? (int) $data['stock_quantity'] : 0,
                'status'         => in_array($data['status'] ?? '', ['active', 'inactive']) ? $data['status'] : 'active',
                'created_at'     => now(),
                'updated_at'     => now(),
            ];

            if (count($chunk) >= $chunkSize) {
                Product::insert($chunk);
                $imported += count($chunk);
                $chunk = [];
            }
        }

        if (! empty($chunk)) {
            Product::insert($chunk);
            $imported += count($chunk);
        }

        fclose($handle);

        return $imported;
    }

    public function failed(\Throwable $e): void
    {
        Log::error("ImportProductsJob failed", [
            'tenant_id' => $this->tenantId,
            'file'      => $this->filePath,
            'error'     => $e->getMessage(),
        ]);

        Storage::delete($this->filePath);
    }
}