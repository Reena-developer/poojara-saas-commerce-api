<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\Api\V1\Customer\PlaceOrderRequest;
use App\Http\Resources\Api\V1\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends BaseController
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * @OA\Post(
     *     path="/api/v1/customer/orders",
     *     tags={"Customer"},
     *     summary="Place an order",
     *     operationId="placeOrder",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"tenant_id","items"},
     *             @OA\Property(property="tenant_id", type="integer", example=1, description="Merchant ID"),
     *             @OA\Property(property="notes",     type="string",  example="Please deliver by 5pm"),
     *             @OA\Property(
     *                 property="items",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="product_id", type="integer", example=1),
     *                     @OA\Property(property="quantity",   type="integer", example=2)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Order placed"),
     *     @OA\Response(response=422, description="Insufficient stock or validation error"),
     *     @OA\Response(response=404, description="Product not found")
     * )
     */
    public function store(PlaceOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->orderService->placeOrder(
                $request->user()->id,
                $request->validated()
            );

            return $this->created(new OrderResource($order), 'Order placed successfully.');

        } catch (\RuntimeException $e) {
            return $this->error($e->getMessage(), 422);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/v1/customer/orders",
     *     tags={"Customer"},
     *     summary="List customer orders",
     *     operationId="customerOrders",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Orders list")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->orderService->getCustomerOrders(
            $request->user()->id,
            $request->only(['status', 'per_page', 'page'])
        );

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved.',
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
     *     path="/api/v1/customer/orders/{order}",
     *     tags={"Customer"},
     *     summary="Get order detail",
     *     operationId="customerOrderDetail",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="order",       in="path",  required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="schema_name", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Order detail"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(Request $request, int $order): JsonResponse
    {
        $schemaName = $request->query('schema_name');

        if (! $schemaName) {
            return $this->error('schema_name query parameter is required.', 422);
        }

        $model = $this->orderService->getOrderDetail(
            $schemaName,
            $order,
            $request->user()->id
        );

        if (! $model) {
            return $this->notFound('Order not found.');
        }

        return $this->success(new OrderResource($model));
    }
}