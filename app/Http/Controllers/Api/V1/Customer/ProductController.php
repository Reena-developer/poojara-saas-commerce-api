<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Api\BaseController;
use App\Services\PublicProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends BaseController
{
    public function __construct(
        private readonly PublicProductService $productService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/v1/products",
     *     tags={"Products"},
     *     summary="Browse all active products (public)",
     *     operationId="publicProducts",
     *     @OA\Parameter(name="search",      in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="merchant_id", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="min_price",   in="query", @OA\Schema(type="number")),
     *     @OA\Parameter(name="max_price",   in="query", @OA\Schema(type="number")),
     *     @OA\Parameter(name="sort_by",     in="query", @OA\Schema(type="string", enum={"price","name","created_at"})),
     *     @OA\Parameter(name="sort_dir",    in="query", @OA\Schema(type="string", enum={"asc","desc"})),
     *     @OA\Parameter(name="per_page",    in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Products list across all merchants")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->productService->browse($request->only([
            'search', 'merchant_id', 'min_price', 'max_price',
            'sort_by', 'sort_dir', 'per_page', 'page',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Products retrieved.',
            'data'    => $result['data'],
            'pagination' => [
                'total'        => $result['total'],
                'per_page'     => $result['per_page'],
                'current_page' => $result['current_page'],
                'last_page'    => $result['last_page'],
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/products/{product}",
     *     tags={"Products"},
     *     summary="Get a single product (public)",
     *     operationId="publicProductDetail",
     *     @OA\Parameter(name="product",     in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="schema_name", in="query", required=true, description="Merchant schema e.g. tenant_1", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Product detail"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(Request $request, int $product): JsonResponse
    {
        $schemaName = $request->query('schema_name');

        if (! $schemaName) {
            return $this->error('schema_name query parameter is required.', 422);
        }

        $result = $this->productService->getProduct($schemaName, $product);

        if (! $result) {
            return $this->notFound('Product not found.');
        }

        return $this->success($result);
    }
}