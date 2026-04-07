<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\Role;
use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\Api\V1\Admin\MerchantListRequest;
use App\Http\Requests\Api\V1\Admin\OrderListRequest;
use App\Http\Resources\Api\V1\MerchantResource;
use App\Http\Resources\Api\V1\OrderItemResource;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\User;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;

class AdminController extends BaseController
{
    public function __construct(
        private readonly AdminService $adminService
    ) {}

    // ── GET /api/v1/admin/merchants ───────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/admin/merchants",
     *     tags={"Admin"},
     *     summary="List all merchants",
     *     operationId="adminMerchants",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query", required=false, @OA\Schema(type="string", enum={"pending","approved","rejected"})),
     *     @OA\Parameter(name="search",   in="query", required=false, @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", required=false, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Merchants list"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function merchants(MerchantListRequest $request): JsonResponse
    {
        $paginator = $this->adminService->getMerchants($request->validated());

        return $this->paginated($paginator, 'Merchants retrieved.');
    }

    // ── PATCH /api/v1/admin/merchants/{merchant}/approve ─────────────────────

    /**
     * @OA\Patch(
     *     path="/api/v1/admin/merchants/{merchant}/approve",
     *     tags={"Admin"},
     *     summary="Approve a merchant",
     *     operationId="adminApproveMerchant",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="merchant", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Merchant approved — schema created"),
     *     @OA\Response(response=404, description="Merchant not found"),
     *     @OA\Response(response=422, description="Already approved or rejected")
     * )
     */
    public function approveMerchant(int $merchant): JsonResponse
    {
        $user = User::where('id', $merchant)
            ->where('role', Role::MERCHANT->value)
            ->first();

        if (! $user) {
            return $this->notFound('Merchant not found.');
        }

        if ($user->merchant_status === 'approved') {
            return $this->error('Merchant is already approved.', 422);
        }

        $updated = $this->adminService->approveMerchant($user);

        return $this->success(
            new MerchantResource($updated),
            'Merchant approved. Schema provisioned.'
        );
    }

    // ── PATCH /api/v1/admin/merchants/{merchant}/reject ───────────────────────

    /**
     * @OA\Patch(
     *     path="/api/v1/admin/merchants/{merchant}/reject",
     *     tags={"Admin"},
     *     summary="Reject a merchant",
     *     operationId="adminRejectMerchant",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="merchant", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Merchant rejected"),
     *     @OA\Response(response=404, description="Merchant not found")
     * )
     */
    public function rejectMerchant(int $merchant): JsonResponse
    {
        $user = User::where('id', $merchant)
            ->where('role', Role::MERCHANT->value)
            ->first();

        if (! $user) {
            return $this->notFound('Merchant not found.');
        }

        if ($user->merchant_status === 'approved') {
            return $this->error('Cannot reject an already approved merchant.', 422);
        }

        $updated = $this->adminService->rejectMerchant($user);

        return $this->success(new MerchantResource($updated), 'Merchant rejected.');
    }

    // ── GET /api/v1/admin/orders ──────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/admin/orders",
     *     tags={"Admin"},
     *     summary="List all orders across merchants",
     *     operationId="adminOrders",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",      in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="merchant_id", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date_from",   in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="date_to",     in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="per_page",    in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Orders list")
     * )
     */
    public function orders(OrderListRequest $request): JsonResponse
    {
        $result = $this->adminService->getAllOrders($request->validated());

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

    // ── GET /api/v1/admin/orders/{orderId} ────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/api/v1/admin/orders/{orderId}",
     *     tags={"Admin"},
     *     summary="Get order detail",
     *     operationId="adminOrderDetail",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="orderId",    in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="schema_name",in="query", required=true, description="Merchant schema name", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="Order detail"),
     *     @OA\Response(response=404, description="Order not found")
     * )
     */
    public function orderDetail(int $orderId): JsonResponse
    {
        $schemaName = request('schema_name');

        if (! $schemaName) {
            return $this->error('schema_name query parameter is required.', 422);
        }

        $result = $this->adminService->getOrderDetail($schemaName, $orderId);

        if (! $result) {
            return $this->notFound('Order not found.');
        }

        $order           = $result['order'];
        $order->customer = $result['user'] ? [
            'id'    => $result['user']->id,
            'name'  => $result['user']->name,
            'email' => $result['user']->email,
        ] : null;

        return $this->success(new OrderResource($order->load('items.product')));
    }
}