<?php

namespace App\Services;

use App\Jobs\ImportProductsJob;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Laravel\Facades\Image;

class ProductService
{
    private const TTL = 300;


    public function list(array $filters = []): LengthAwarePaginator
    {
        $perPage = (int) ($filters['per_page'] ?? 15);
        $page    = (int) ($filters['page'] ?? 1);
        $schema  = $this->currentSchema();
        $cacheKey = $this->listCacheKey($schema, $filters);

        $cached = Cache::remember($cacheKey, self::TTL, function () use ($filters, $perPage, $page) {
            $query = $this->buildListQuery($filters);
            $total = $query->count();
            $items = $query->with('images')
                ->offset(($page - 1) * $perPage)
                ->limit($perPage)
                ->get()
                ->toArray(); 

            return compact('items', 'total');
        });

        return new LengthAwarePaginator(
            collect($cached['items']),
            $cached['total'],
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    private function buildListQuery(array $filters)
    {
        $query = Product::orderBy(
            $filters['sort_by']  ?? 'created_at',
            $filters['sort_dir'] ?? 'desc'
        );

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $query->where(function ($q) use ($filters) {
                $q->where('name', 'ilike', '%' . $filters['search'] . '%')
                  ->orWhere('sku', 'ilike', '%' . $filters['search'] . '%');
            });
        }

        return $query;
    }


    public function create(array $data, array $imageFiles = []): Product
    {
        $product = Product::create([
            'name'           => $data['name'],
            'sku'            => $data['sku'],
            'description'    => $data['description'] ?? null,
            'price'          => $data['price'],
            'stock_quantity' => $data['stock_quantity'],
            'status'         => $data['status'] ?? 'active',
        ]);

        if (! empty($imageFiles)) {
            $this->storeImages($product, $imageFiles);
        }

        $this->invalidateCache($this->currentSchema());

        return $product->load('images');
    }


    public function update(Product $product, array $data, array $imageFiles = []): Product
    {
        $product->update(array_filter([
            'name'           => $data['name']          ?? null,
            'sku'            => $data['sku']            ?? null,
            'description'    => $data['description']   ?? null,
            'price'          => $data['price']          ?? null,
            'stock_quantity' => $data['stock_quantity'] ?? null,
            'status'         => $data['status']         ?? null,
        ], fn ($v) => $v !== null));

        if (! empty($imageFiles)) {
            $this->storeImages($product, $imageFiles);
        }

        $this->invalidateCache($this->currentSchema());

        return $product->load('images');
    }


    public function delete(Product $product): void
    {
        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        $product->delete();

        $this->invalidateCache($this->currentSchema());
    }


    public function updateStock(Product $product, int $quantity): Product
    {
        $product->update(['stock_quantity' => $quantity]);
        $this->invalidateCache($this->currentSchema());
        return $product->fresh();
    }

    public function dispatchImport(UploadedFile $file, int $tenantId, int $userId): string
    {
        $path = $file->store('imports', 'local');
        ImportProductsJob::dispatch($tenantId, $path, $userId);
        return $path;
    }


    private function storeImages(Product $product, array $files): void
    {
        $isPrimary = $product->images()->count() === 0;
        $order     = $product->images()->max('sort_order') ?? 0;

        foreach ($files as $file) {
            $filename = uniqid('product_', true) . '.webp';
            $path     = 'products/' . $product->id . '/' . $filename;

            $image = Image::read($file)->cover(800, 800)->toWebp(85);
            Storage::disk('public')->put($path, $image);

            ProductImage::create([
                'product_id' => $product->id,
                'path'       => $path,
                'is_primary' => $isPrimary,
                'sort_order' => ++$order,
            ]);

            $isPrimary = false;
        }
    }


    public static function invalidateCache(string $schema): void
    {
        Cache::put("products:version:{$schema}", now()->timestamp, self::TTL * 10);
    }

    private function listCacheKey(string $schema, array $filters): string
    {
        $version = Cache::get("products:version:{$schema}", 0);

        return implode(':', [
            'products',
            $schema,
            $version,
            $filters['page']     ?? 1,
            $filters['per_page'] ?? 15,
            $filters['status']   ?? 'all',
            md5($filters['search']  ?? ''),
            $filters['sort_by']  ?? 'created_at',
            $filters['sort_dir'] ?? 'desc',
        ]);
    }

    private function currentSchema(): string
    {
        $result = DB::selectOne("SHOW search_path");
        $path   = $result->search_path ?? 'public';
        $first  = trim(explode(',', $path)[0], ' "');
        return $first ?: 'public';
    }
}