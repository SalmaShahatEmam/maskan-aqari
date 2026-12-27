<?php

namespace App\Http\Controllers\Api\V1\Client;

use App\Actions\Order\InitiatePaymentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Client\CheckoutOrderRequest;
use App\Http\Resources\Api\V1\Dashboard\OrderResource;
use App\Http\Resources\Api\V1\Dashboard\PaymentResource;
use App\Models\Order;
use App\Models\User;
use App\Services\Payment\PaymentService;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    use ApiResponseTrait;

    /**
     * List Supported Payment Providers.
     *
     * Return the supported checkout payment providers and methods.
     */
    public function paymentMethods(PaymentService $paymentService): JsonResponse
    {
        return $this->respondWithSuccess(__('Payment methods list'), [
            'providers' => $paymentService->getSupportedProviders(),
        ]);
    }

    /**
     * Initiate Order Checkout.
     *
     * Initiate a payment session for an order owned by the authenticated user and return checkout details.
     */
    public function checkout(
        CheckoutOrderRequest $request,
        Order $order,
        InitiatePaymentAction $initiatePaymentAction
    ): JsonResponse {
        if ((int) $order->user_id !== (int) auth('api')->id()) {
            return $this->errorForbidden(__('Forbidden'));
        }

        /** @var User $user */
        $user = auth('api')->user();
        $validated = $request->validated();

        $result = $initiatePaymentAction->handle(
            order: $order,
            user: $user,
            provider: $validated['provider'],
            paymentMethod: $validated['payment_method'],
            paymentOption: $validated['payment_option'] ?? null,
        );

        return $this->respondWithSuccess(__('Checkout initiated successfully'), [
            'order' => OrderResource::make($result['order']),
            'payment' => PaymentResource::make($result['payment']),
            'checkout_url' => $result['checkout_url'],
            'client_secret' => $result['client_secret'],
            'public_key' => $result['public_key'],
        ]);
    }
}
