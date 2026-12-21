<?php

namespace App\Actions\Order;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Transaction;
use App\Repositories\Contracts\OrderContract;
use App\Repositories\Contracts\PaymentContract;
use App\Services\Payment\Providers\PaymobService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class HandlePaymobCallbackAction
{
    public function __construct(
        protected PaymobService $paymobService,
        protected OrderContract $orderRepository,
        protected PaymentContract $paymentRepository,
    ) {
    }

    /**
     * Verify Paymob HMAC and idempotently update Payment and Order statuses.
     *
     * @return array{order: Order, payment?: Payment, transaction?: Transaction, already_processed: bool}
     */
    public function handle(array $payload, ?string $hmac): array
    {
        if (! $this->paymobService->verifyHmac($payload, $hmac)) {
            Log::warning('Paymob callback rejected due to invalid HMAC signature.');
            throw new AccessDeniedHttpException(__('Invalid Paymob callback signature.'));
        }

        $source = isset($payload['obj']) && is_array($payload['obj']) ? $payload['obj'] : $payload;

        $merchantOrderId = data_get($source, 'order.merchant_order_id', data_get($source, 'merchant_order_id'));
        $paymobOrderId = data_get($source, 'order.id', data_get($source, 'order'));
        $paymobTransactionId = data_get($source, 'id');
        $amountCents = (int) data_get($source, 'amount_cents', 0);
        $currency = strtoupper((string) data_get($source, 'currency', ''));

        $isSuccess = $this->toBool(data_get($source, 'success', false));
        $isPending = $this->toBool(data_get($source, 'pending', false));
        $errorOccurred = $this->toBool(data_get($source, 'error_occured', false));
        $isRefunded = $this->toBool(data_get($source, 'is_refunded', false));
        $isVoided = $this->toBool(data_get($source, 'is_voided', false));

        $callbackMeta = [
            'gateway' => 'paymob',
            'paymob_order_id' => $paymobOrderId !== null ? (string) $paymobOrderId : null,
            'paymob_transaction_id' => $paymobTransactionId !== null ? (string) $paymobTransactionId : null,
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'success' => $isSuccess,
            'pending' => $isPending,
            'error_occured' => $errorOccurred,
            'is_refunded' => $isRefunded,
            'is_voided' => $isVoided,
            'source_type' => data_get($source, 'source_data.type', data_get($source, 'source_data_type')),
            'source_sub_type' => data_get($source, 'source_data.sub_type', data_get($source, 'source_data_sub_type')),
            'received_at' => now()->toIso8601String(),
        ];

        $result = DB::transaction(function () use (
            $merchantOrderId,
            $paymobOrderId,
            $paymobTransactionId,
            $amountCents,
            $currency,
            $isSuccess,
            $isPending,
            $errorOccurred,
            $isRefunded,
            $isVoided,
            $callbackMeta,
        ): array {
            $payment = $this->findLockedPayment(
                is_string($merchantOrderId) ? $merchantOrderId : null,
                $paymobOrderId !== null ? (string) $paymobOrderId : null
            );

            if ($payment !== null) {
                return $this->processPaymentRecord(
                    payment: $payment,
                    paymobTransactionId: $paymobTransactionId !== null ? (string) $paymobTransactionId : null,
                    amountCents: $amountCents,
                    currency: $currency,
                    isSuccess: $isSuccess,
                    isPending: $isPending,
                    errorOccurred: $errorOccurred,
                    isRefunded: $isRefunded,
                    isVoided: $isVoided,
                    callbackMeta: $callbackMeta,
                );
            }

            return $this->processLegacyTransactionRecord(
                merchantOrderId: is_string($merchantOrderId) ? $merchantOrderId : null,
                paymobOrderId: $paymobOrderId !== null ? (int) $paymobOrderId : null,
                amountCents: $amountCents,
                isSuccess: $isSuccess,
                isPending: $isPending,
                errorOccurred: $errorOccurred,
                isRefunded: $isRefunded,
                isVoided: $isVoided,
                callbackMeta: $callbackMeta,
            );
        });

        Log::info('Paymob callback processed', [
            'order_id' => $result['order']->id,
            'payment_id' => $result['payment']?->id,
            'paymob_transaction_id' => $paymobTransactionId,
            'already_processed' => $result['already_processed'],
            'order_status' => $result['order']->status instanceof OrderStatusEnum
                ? $result['order']->status->value
                : $result['order']->status,
            'payment_status' => $result['payment']?->status instanceof PaymentStatusEnum
                ? $result['payment']->status->value
                : ($result['payment']?->status ?? null),
        ]);

        return $result;
    }

    private function findLockedPayment(?string $merchantOrderId, ?string $paymobOrderId): ?Payment
    {
        $query = Payment::query()->where('provider', 'paymob');

        if ($merchantOrderId !== null && $merchantOrderId !== '') {
            $payment = (clone $query)->where('provider_reference', $merchantOrderId)->lockForUpdate()->first();
            if ($payment !== null) {
                return $payment;
            }
        }

        if ($paymobOrderId !== null && $paymobOrderId !== '') {
            return (clone $query)->where('provider_order_id', $paymobOrderId)->lockForUpdate()->first();
        }

        return null;
    }

    private function processPaymentRecord(
        Payment $payment,
        ?string $paymobTransactionId,
        int $amountCents,
        string $currency,
        bool $isSuccess,
        bool $isPending,
        bool $errorOccurred,
        bool $isRefunded,
        bool $isVoided,
        array $callbackMeta,
    ): array {
        /** @var Order $order */
        $order = Order::query()
            ->whereKey($payment->order_id)
            ->lockForUpdate()
            ->firstOrFail();

        if ((int) $payment->user_id !== (int) $order->user_id) {
            throw new UnprocessableEntityHttpException(__('Payment and order owner mismatch.'));
        }

        if ($amountCents !== (int) $payment->amount) {
            throw new UnprocessableEntityHttpException(__('Callback amount mismatch.'));
        }

        if ($currency !== '' && $currency !== strtoupper((string) $payment->currency)) {
            throw new UnprocessableEntityHttpException(__('Callback currency mismatch.'));
        }

        $alreadyPaid = $payment->status === PaymentStatusEnum::PAID
            || ($order->status === OrderStatusEnum::CONFIRMED && ! $isRefunded && ! $isVoided);

        if ($alreadyPaid && ! $isRefunded && ! $isVoided) {
            return [
                'order' => $order->fresh(['user', 'orderItems.item', 'payments']),
                'payment' => $payment,
                'already_processed' => true,
            ];
        }

        $existingResponse = is_array($payment->gateway_response) ? $payment->gateway_response : [];
        $updatedResponse = array_merge($existingResponse, ['callback' => $callbackMeta]);

        if ($isVoided) {
            $payment = $this->paymentRepository->updateStatus($payment, PaymentStatusEnum::CANCELLED, [
                'provider_transaction_id' => $paymobTransactionId,
                'gateway_response' => $updatedResponse,
            ]);
        } elseif ($isRefunded) {
            $payment = $this->paymentRepository->updateStatus($payment, PaymentStatusEnum::REFUNDED, [
                'provider_transaction_id' => $paymobTransactionId,
                'gateway_response' => $updatedResponse,
            ]);
            $order = $this->orderRepository->update($order, [
                'payment_status' => PaymentStatusEnum::REFUNDED->value,
                'status' => OrderStatusEnum::CANCELLED->value,
            ]);
        } elseif ($isPending) {
            $payment = $this->paymentRepository->update($payment, [
                'provider_transaction_id' => $paymobTransactionId,
                'gateway_response' => $updatedResponse,
            ]);
        } elseif ($isSuccess && ! $errorOccurred) {
            $payment = $this->paymentRepository->updateStatus($payment, PaymentStatusEnum::PAID, [
                'provider_transaction_id' => $paymobTransactionId,
                'paid_at' => $payment->paid_at ?? now(),
                'gateway_response' => $updatedResponse,
            ]);

            $order = $this->orderRepository->update($order, [
                'status' => OrderStatusEnum::CONFIRMED->value,
                'payment_status' => PaymentStatusEnum::PAID->value,
            ]);
        } else {
            $payment = $this->paymentRepository->updateStatus($payment, PaymentStatusEnum::FAILED, [
                'provider_transaction_id' => $paymobTransactionId,
                'gateway_response' => $updatedResponse,
            ]);

            if ($order->status !== OrderStatusEnum::CONFIRMED && $order->payment_status !== PaymentStatusEnum::PAID) {
                $order = $this->orderRepository->update($order, [
                    'status' => OrderStatusEnum::WAITING_FOR_PAYMENT->value,
                    'payment_status' => PaymentStatusEnum::FAILED->value,
                ]);
            }
        }

        return [
            'order' => $order->fresh(['user', 'orderItems.item', 'payments']),
            'payment' => $payment->fresh(),
            'already_processed' => false,
        ];
    }

    private function processLegacyTransactionRecord(
        ?string $merchantOrderId,
        ?int $paymobOrderId,
        int $amountCents,
        bool $isSuccess,
        bool $isPending,
        bool $errorOccurred,
        bool $isRefunded,
        bool $isVoided,
        array $callbackMeta,
    ): array {
        $transactionQuery = Transaction::query()->where('transactionable_type', Order::class);

        if ($merchantOrderId !== null && $merchantOrderId !== '') {
            $transactionQuery->where('pay_id', $merchantOrderId);
        } elseif ($paymobOrderId !== null) {
            $transactionQuery->where('pay_data->paymob_order_id', $paymobOrderId);
        } else {
            throw new NotFoundHttpException(__('Payment reference not found in callback.'));
        }

        /** @var Transaction|null $transaction */
        $transaction = $transactionQuery->lockForUpdate()->first();
        if (! $transaction) {
            throw new NotFoundHttpException(__('Order payment record not found.'));
        }

        /** @var Order $order */
        $order = Order::query()
            ->whereKey($transaction->transactionable_id)
            ->lockForUpdate()
            ->firstOrFail();

        $expectedCents = (int) round(((float) $transaction->amount) * 100);
        if ($amountCents !== $expectedCents) {
            throw new UnprocessableEntityHttpException(__('Callback amount mismatch.'));
        }

        $alreadyPaid = $transaction->paid_at !== null
            && (bool) $transaction->status === true
            && $order->payment_status === PaymentStatusEnum::PAID;

        if ($alreadyPaid && ! $isRefunded && ! $isVoided) {
            return [
                'order' => $order->fresh(['user', 'orderItems.item', 'payments']),
                'transaction' => $transaction,
                'already_processed' => true,
            ];
        }

        $existingPayData = is_array($transaction->pay_data) ? $transaction->pay_data : [];

        if ($isRefunded || $isVoided) {
            $transaction->update([
                'status' => false,
                'pay_data' => array_merge($existingPayData, ['callback' => $callbackMeta]),
            ]);
            $order = $this->orderRepository->update($order, [
                'payment_status' => PaymentStatusEnum::REFUNDED->value,
                'status' => OrderStatusEnum::CANCELLED->value,
            ]);
        } elseif ($isPending) {
            $transaction->update([
                'pay_data' => array_merge($existingPayData, ['callback' => $callbackMeta]),
            ]);
        } elseif ($isSuccess && ! $errorOccurred) {
            $transaction->update([
                'status' => true,
                'paid_at' => $transaction->paid_at ?? now(),
                'pay_data' => array_merge($existingPayData, ['callback' => $callbackMeta]),
            ]);
            $order = $this->orderRepository->update($order, [
                'payment_status' => PaymentStatusEnum::PAID->value,
                'status' => OrderStatusEnum::CONFIRMED->value,
            ]);
        } else {
            $transaction->update([
                'status' => false,
                'pay_data' => array_merge($existingPayData, ['callback' => $callbackMeta]),
            ]);
            if ($order->payment_status !== PaymentStatusEnum::PAID) {
                $order = $this->orderRepository->update($order, [
                    'payment_status' => PaymentStatusEnum::FAILED->value,
                ]);
            }
        }

        return [
            'order' => $order->fresh(['user', 'orderItems.item', 'payments']),
            'transaction' => $transaction->fresh(),
            'already_processed' => false,
        ];
    }

    private function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
