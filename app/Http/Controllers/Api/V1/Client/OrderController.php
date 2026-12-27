<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Actions\Order\CreateOrderAction;
use App\Actions\Order\PayOrderAction;
use App\Enum\Transaction\PaymentMethodsEnum;
use App\Enum\Transaction\PaymobPaymentMethodEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Client\PayOnlineOrderRequest;
use App\Http\Requests\Api\V1\Client\PayOrderRequest;
use App\Http\Requests\Api\V1\Client\StoreOrderRequest;
use App\Http\Resources\Api\V1\Dashboard\OrderResource;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderContract;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponseTrait;

    public function __construct(protected OrderContract $repository)
    {
    }

    /**
     * List Client Orders.
     *
     * Return a paginated list of orders belonging to the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $limit = max(1, min((int) $request->input('limit', 10), 100));

        $orders = $this->repository->search(
            filters: $request->only(['payment_status', 'status', 'order_number']),
            relations: ['orderItems.item', 'payments'],
            page: true,
            limit: $limit,
            orderBy: (string) $request->input('orderBy', 'id'),
            orderDir: (string) $request->input('orderDir', 'desc'),
            conditions: ['where' => ['user_id' => auth('api')->id()]],
        );

        return $this->respondWithSuccess(__('Orders list'), [
            'orders' => OrderResource::collection($orders)->response()->getData(true),
        ]);
    }

    /**
     * Create Order.
     *
     * Create a new order for the authenticated user from the requested items.
     */
    public function store(StoreOrderRequest $request, CreateOrderAction $createOrderAction): JsonResponse
    {
        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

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
     * Return details for a single order owned by the authenticated user.
     */
    public function show(Order $order): JsonResponse
    {
        if ((int) $order->user_id !== (int) auth('api')->id()) {
            return $this->errorForbidden(__('Forbidden'));
        }

        $order->loadMissing(['user', 'orderItems.item', 'payments']);

        return $this->respondWithSuccess(__('Order details'), [
            'order' => OrderResource::make($order),
        ]);
    }

    /**
     * List Payment Methods.
     *
     * Return the available payment methods (Paymob with sub-methods, Cash, and Wallet Balance).
     */
    public function paymentMethods(): JsonResponse
    {
        return $this->respondWithSuccess(__('Payment methods list'), [
            'payment_methods' => [
                [
                    'key' => PaymentMethodsEnum::PAYMOB,
                    'aliases' => [PaymentMethodsEnum::ONLINE],
                    'label' => __('Paymob'),
                    'sub_methods' => [
                        [
                            'key' => PaymobPaymentMethodEnum::CARD->value,
                            'label' => __('Bank Card'),
                            'requires_wallet_number' => false,
                        ],
                        [
                            'key' => PaymobPaymentMethodEnum::WALLET->value,
                            'label' => __('Mobile Wallet'),
                            'requires_wallet_number' => true,
                        ],
                        [
                            'key' => PaymobPaymentMethodEnum::KIOSK->value,
                            'label' => __('Kiosk (Fawry / Aman)'),
                            'requires_wallet_number' => false,
                        ],
                    ],
                ],
                [
                    'key' => PaymentMethodsEnum::CASH,
                    'label' => __('Cash'),
                    'sub_methods' => [],
                ],
                [
                    'key' => PaymentMethodsEnum::PAY_ORDER,
                    'label' => __('Wallet Balance'),
                    'sub_methods' => [],
                ],
            ],
        ]);
    }

    /**
     * Pay Order.
     *
     * Process payment for an order owned by the authenticated user using the selected payment method.
     */
    public function pay(PayOrderRequest $request, Order $order, PayOrderAction $payOrderAction): JsonResponse
    {
        if ((int) $order->user_id !== (int) auth('api')->id()) {
            return $this->errorForbidden(__('Forbidden'));
        }

        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $paymobMethod = isset($validated['paymob_method'])
            ? PaymobPaymentMethodEnum::from($validated['paymob_method'])
            : null;

        $result = $payOrderAction->handle(
            order: $order,
            user: $user,
            paymentMethod: $validated['payment_method'],
            paymobMethod: $paymobMethod,
            walletNumber: $validated['wallet_number'] ?? null,
        );

        return $this->respondWithSuccess(__('Order payment processed successfully'), $this->buildPaymentResponseData($result));
    }

    /**
     * Pay Order Online (Paymob).
     *
     * Generate a Paymob online payment link for an order owned by the authenticated user.
     */
    public function payOnline(PayOnlineOrderRequest $request, Order $order, PayOrderAction $payOrderAction): JsonResponse
    {
        if ((int) $order->user_id !== (int) auth('api')->id()) {
            return $this->errorForbidden(__('Forbidden'));
        }

        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $paymobMethod = isset($validated['paymob_method'])
            ? PaymobPaymentMethodEnum::from($validated['paymob_method'])
            : PaymobPaymentMethodEnum::CARD;

        $result = $payOrderAction->handle(
            order: $order,
            user: $user,
            paymentMethod: PaymentMethodsEnum::PAYMOB,
            paymobMethod: $paymobMethod,
            walletNumber: $validated['wallet_number'] ?? null,
        );

        return $this->respondWithSuccess(__('Paymob payment link generated successfully'), $this->buildPaymentResponseData($result));
    }

    private function buildPaymentResponseData(array $result): array
    {
        $data = [
            'order' => OrderResource::make($result['order']),
        ];

        if (! empty($result['paymob_method'])) {
            $data['paymob_method'] = $result['paymob_method'];
        }

        if (! empty($result['payment_url'])) {
            $data['payment_url'] = $result['payment_url'];
        }

        if (! empty($result['bill_reference'])) {
            $data['bill_reference'] = $result['bill_reference'];
        }

        if (! empty($result['pay_id'])) {
            $data['pay_id'] = $result['pay_id'];
        }

        return $data;
    }
}
