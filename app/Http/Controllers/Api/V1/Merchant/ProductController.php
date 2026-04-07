<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\Api\V1\Merchant\ImportProductsRequest;
use App\Http\Requests\Api\V1\Merchant\StoreProductRequest;
use App\Http\Requests\Api\V1\Merchant\UpdateProductRequest;
use App\Http\Requests\Api\V1\Merchant\UpdateStockRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends BaseController
{
    public function __construct(
        private readonly ProductService $productService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/merchant/products",
     *     tags={"Merchant"},
     *     summary="List merchant products",
     *     operationId="merchantProducts",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query", @OA\Schema(type="string", enum={"active","inactive"})),
     *     @OA\Parameter(name="search",   in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Products list")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $paginator = $this->productService->list($request->only([
            'status', 'search', 'per_page', 'sort_by', 'sort_dir',
        ]));

        return $this->paginated($paginator, 'Products retrieved.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/merchant/products",
     *     tags={"Merchant"},
     *     summary="Create a product",
     *     operationId="merchantCreateProduct",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"name","sku","price","stock_quantity"},
     *                 @OA\Property(property="name",           type="string"),
     *                 @OA\Property(property="sku",            type="string"),
     *                 @OA\Property(property="description",    type="string"),
     *                 @OA\Property(property="price",          type="number"),
     *                 @OA\Property(property="stock_quantity", type="integer"),
     *                 @OA\Property(property="status",         type="string", enum={"active","inactive"}),
     *                 @OA\Property(property="images[]",       type="array", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Product created"),
     *     @OA\Response(response=422, description="Validation failed")
     * )
     */
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productService->create(
            $request->validated(),
            $request->file('images', [])
        );

        return $this->created(new ProductResource($product), 'Product created.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/merchant/products/{product}",
     *     tags={"Merchant"},
     *     summary="Get a product",
     *     operationId="merchantGetProduct",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Product detail"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(int $product): JsonResponse
    {
        $model = Product::with('images')->find($product);

        if (! $model) {
            return $this->notFound('Product not found.');
        }

        return $this->success(new ProductResource($model));
    }

    /**
     * @OA\Post(
     *     path="/api/v1/merchant/products/{product}",
     *     tags={"Merchant"},
     *     summary="Update a product (use POST with _method=PUT for multipart)",
     *     operationId="merchantUpdateProduct",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Product updated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function update(UpdateProductRequest $request, int $product): JsonResponse
    {
        $model = Product::find($product);

        if (! $model) {
            return $this->notFound('Product not found.');
        }

        $updated = $this->productService->update(
            $model,
            $request->validated(),
            $request->file('images', [])
        );

        return $this->success(new ProductResource($updated), 'Product updated.');
    }

    /**
     * @OA\Delete(
     *     path="/api/v1/merchant/products/{product}",
     *     tags={"Merchant"},
     *     summary="Delete a product",
     *     operationId="merchantDeleteProduct",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Product deleted"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function destroy(int $product): JsonResponse
    {
        $model = Product::find($product);

        if (! $model) {
            return $this->notFound('Product not found.');
        }

        $this->productService->delete($model);

        return $this->success([], 'Product deleted.');
    }

    /**
     * @OA\Post(
     *     path="/api/v1/merchant/products/import",
     *     tags={"Merchant"},
     *     summary="Bulk import products via CSV",
     *     operationId="merchantImportProducts",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(@OA\Property(property="file", type="string", format="binary"))
     *         )
     *     ),
     *     @OA\Response(response=200, description="Import queued — non-blocking"),
     *     @OA\Response(response=422, description="Validation failed")
     * )
     */
    public function import(ImportProductsRequest $request): JsonResponse
    {
        $user = $request->user();

        $jobPath = $this->productService->dispatchImport(
            $request->file('file'),
            $user->tenant_id,
            $user->id
        );

        return $this->success([
            'message' => 'Import queued. Products will be available shortly.',
            'file'    => basename($jobPath),
        ], 'Import dispatched.');
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/merchant/products/{product}/stock",
     *     tags={"Merchant"},
     *     summary="Update product stock",
     *     operationId="merchantUpdateStock",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="product", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(@OA\Property(property="stock_quantity", type="integer", example=50))
     *     ),
     *     @OA\Response(response=200, description="Stock updated"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function updateStock(UpdateStockRequest $request, int $product): JsonResponse
    {
        $model = Product::find($product);

        if (! $model) {
            return $this->notFound('Product not found.');
        }

        $updated = $this->productService->updateStock($model, $request->stock_quantity);

        return $this->success(new ProductResource($updated), 'Stock updated.');
    }
}