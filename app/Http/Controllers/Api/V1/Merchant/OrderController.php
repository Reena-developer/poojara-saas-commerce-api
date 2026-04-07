<?php

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Http\Controllers\Api\BaseController;
use App\Http\Resources\Api\V1\OrderResource;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends BaseController
{
    /**
     * @OA\Get(
     *     path="/api/v1/merchant/orders",
     *     tags={"Merchant"},
     *     summary="List merchant orders",
     *     operationId="merchantOrders",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Orders list")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::orderBy('created_at', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        $paginator = $query->paginate($request->integer('per_page', 15));

        // Hydrate customer info from public schema
        $userIds = collect($paginator->items())->pluck('user_id')->unique();
        $users   = User::whereIn('id', $userIds)->get()->keyBy('id');

        $paginator->getCollection()->transform(function (Order $order) use ($users) {
            $user           = $users->get($order->user_id);
            $order->customer = $user ? [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
            ] : null;
            return $order;
        });

        return $this->paginated($paginator, 'Orders retrieved.');
    }

    /**
     * @OA\Get(
     *     path="/api/v1/merchant/orders/{order}",
     *     tags={"Merchant"},
     *     summary="Get order detail",
     *     operationId="merchantOrderDetail",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Order detail"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(int $order): JsonResponse
    {
        $model = Order::with('items.product')->find($order);

        if (! $model) {
            return $this->notFound('Order not found.');
        }

        $user           = User::find($model->user_id);
        $model->customer = $user ? [
            'id'    => $user->id,
            'name'  => $user->name,
            'email' => $user->email,
        ] : null;

        return $this->success(new OrderResource($model));
    }

    /**
     * @OA\Patch(
     *     path="/api/v1/merchant/orders/{order}/status",
     *     tags={"Merchant"},
     *     summary="Update order status",
     *     operationId="merchantUpdateOrderStatus",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="order", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string",
     *                 enum={"placed","processing","shipped","delivered","cancelled"})
     *         )
     *     ),
     *     @OA\Response(response=200, description="Status updated"),
     *     @OA\Response(response=404, description="Not found"),
     *     @OA\Response(response=422, description="Invalid status")
     * )
     */
    public function updateStatus(Request $request, int $order): JsonResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', Order::allowedStatuses())],
        ]);

        $model = Order::find($order);

        if (! $model) {
            return $this->notFound('Order not found.');
        }

        $model->update(['status' => $request->status]);

        return $this->success(new OrderResource($model->fresh()), 'Order status updated.');
    }
}