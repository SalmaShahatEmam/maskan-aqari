<?php

namespace App\Http\Controllers\Api\V1\Dashboard;

use App\Actions\Order\CreateOrderAction;
use App\Actions\Order\UpdateOrderPaymentStatusAction;
use App\Enum\Order\PaymentStatusEnum;
use App\Enum\UserTypeEnum;
use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\Api\V1\Dashboard\OrderRequest;
use App\Http\Requests\Api\V1\Dashboard\UpdateOrderPaymentStatusRequest;
use App\Http\Resources\Api\V1\Dashboard\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderContract;
use Illuminate\Http\JsonResponse;

class OrderController extends BaseApiController
{
    protected array $relations = ['user', 'orderItems.item', 'payments'];

    public function __construct(OrderContract $repository)
    {
        parent::__construct($repository, OrderResource::class, 'orders');

        if (
            auth('api')->check()
            && auth('api')->user()->type === UserTypeEnum::ADMIN
            && ! request()->filled('ignorePermissionCheck')
        ) {
            $this->middleware(['permission:orders-create'])->only('store');
            $this->middleware(['permission:orders-show'])->only('show');
            $this->middleware(['permission:orders-edit'])->only('updatePaymentStatus');
        }
    }

    /**
     * Create Order.
     *
     * Create a new order on behalf of a specified user.
     */
    public function store(OrderRequest $request, CreateOrderAction $createOrderAction): JsonResponse
    {
        $validated = $request->validated();
        $user = User::query()->findOrFail($validated['user_id']);

        $order = $createOrderAction->handle(
            user: $user,
            itemsPayload: $validated['items'],
            notes: $validated['notes'] ?? null,
        );

        return $this->respondWithSuccess(__('Order created successfully'), [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * Show Order Details.
     *
     * Return details for a single order including user, items, and payments.
     */
    public function show(Order $order): JsonResponse
    {
        $order->loadMissing(['user', 'orderItems.item', 'payments']);

        return $this->respondWithSuccess(__('Order details'), [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * Update Order.
     *
     * Update an existing order's details.
     */
    public function update(OrderRequest $request, Order $order): JsonResponse
    {
        $order = $this->repository->update($order, $request->validated());
        $order->loadMissing(['user', 'orderItems.item', 'payments']);

        return $this->respondWithSuccess(__('Order updated successfully'), [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * Update Order Payment Status.
     *
     * Update the payment status for an existing order.
     */
    public function updatePaymentStatus(
        UpdateOrderPaymentStatusRequest $request,
        Order $order,
        UpdateOrderPaymentStatusAction $updateOrderPaymentStatusAction
    ): JsonResponse {
        $paymentStatus = PaymentStatusEnum::from($request->validated('payment_status'));
        $order = $updateOrderPaymentStatusAction->handle($order, $paymentStatus);

        return $this->respondWithSuccess(__('Order payment status updated successfully'), [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * Delete Order.
     *
     * Remove an order from the system.
     */
    public function destroy(Order $order): JsonResponse
    {
        $this->repository->remove($order);

        return $this->respondWithSuccess(trans('messages.responses.deleted'));
    }
}
