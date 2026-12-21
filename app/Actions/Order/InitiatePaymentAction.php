<?php

namespace App\Actions\Order;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Repositories\Contracts\PaymentContract;
use App\Services\Payment\PaymentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class InitiatePaymentAction
{
    public function __construct(
        protected PaymentContract $paymentRepository,
        protected PaymentService $paymentService,
    ) {
    }

    /**
     * Create a new Payment attempt for an eligible order and initiate Paymob Intention.
     *
     * @return array{
     *     order: Order,
     *     payment: Payment,
     *     checkout_url: string,
     *     client_secret: string,
     *     public_key: string
     * }
     */
    public function handle(
        Order $order,
        User $user,
        string $provider,
        string $paymentMethod,
        ?string $paymentOption = null,
    ): array {
        $this->paymentService->assertMethodSupported($provider, $paymentMethod);

        /** @var array{order: Order, payment: Payment} $prepared */
        $prepared = DB::transaction(function () use ($order, $user, $provider, $paymentMethod, $paymentOption): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ((int) $lockedOrder->user_id !== (int) $user->id) {
                throw new AuthorizationException(__('Unauthorized'));
            }

            if ($lockedOrder->status !== OrderStatusEnum::WAITING_FOR_PAYMENT || $lockedOrder->payment_status === PaymentStatusEnum::PAID) {
                throw ValidationException::withMessages([
                    'order' => [__('Order is not eligible for payment.')],
                ]);
            }

            $amount = (int) ($lockedOrder->final_amount ?: round(((float) $lockedOrder->total_price) * 100));
            $currency = strtoupper((string) ($lockedOrder->currency ?: config('services.paymob.currency', 'EGP')));

            /** @var Payment $payment */
            $payment = $this->paymentRepository->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $user->id,
                'provider' => $provider,
                'payment_method' => $paymentMethod,
                'payment_option' => $paymentOption,
                'amount' => $amount,
                'currency' => $currency,
                'status' => PaymentStatusEnum::PENDING->value,
                'provider_reference' => 'PAY-' . Str::uuid(),
            ]);

            return [
                'order' => $lockedOrder,
                'payment' => $payment,
            ];
        });

        /** @var Payment $payment */
        $payment = $prepared['payment'];
        /** @var Order $lockedOrder */
        $lockedOrder = $prepared['order'];

        try {
            $intention = $this->paymentService->initiate($payment, $lockedOrder, $user);
        } catch (Throwable $exception) {
            $this->paymentRepository->updateStatus($payment, PaymentStatusEnum::FAILED, [
                'gateway_response' => [
                    'error' => $exception->getMessage(),
                ],
            ]);

            throw ValidationException::withMessages([
                'payment' => [$exception->getMessage()],
            ]);
        }

        $payment = $this->paymentRepository->update($payment, [
            'provider_intention_id' => $intention['provider_intention_id'],
            'provider_order_id' => $intention['provider_order_id'],
            'checkout_url' => $intention['checkout_url'],
            'gateway_response' => $intention['gateway_response'],
        ]);

        return [
            'order' => $lockedOrder->fresh(['user', 'orderItems.item', 'payments']),
            'payment' => $payment->fresh(),
            'checkout_url' => $intention['checkout_url'],
            'client_secret' => $intention['client_secret'],
            'public_key' => (string) config('services.paymob.public_key', ''),
        ];
    }
}
