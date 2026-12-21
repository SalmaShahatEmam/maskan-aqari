<?php

namespace App\Actions\Order;

use App\Enum\Order\PaymentStatusEnum;
use App\Enum\Transaction\PaymentMethodsEnum;
use App\Enum\Transaction\PaymobPaymentMethodEnum;
use App\Enum\Transaction\TransactionReasonEnum;
use App\Enum\WalletTransactionReasonEnum;
use App\Enum\WalletTransactionTypeEnum;
use App\Enum\WalletTypeEnum;
use App\Models\Order;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\Contracts\OrderContract;
use App\Services\Payment\PaymobService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PayOrderAction
{
    public function __construct(
        protected OrderContract $orderRepository,
        protected PaymobService $paymobService,
    ) {
    }

    /**
     * Process or initiate payment for an existing order.
     *
     * @return array{order: Order, payment_url: ?string, bill_reference: ?string, paymob_method: ?string, pay_id: ?string}
     */
    public function handle(
        Order $order,
        User $user,
        string $paymentMethod,
        ?PaymobPaymentMethodEnum $paymobMethod = null,
        ?string $walletNumber = null,
    ): array {
        if (in_array($paymentMethod, [PaymentMethodsEnum::ONLINE, PaymentMethodsEnum::PAYMOB], true)) {
            return $this->initiatePaymobOnlinePayment(
                order: $order,
                user: $user,
                channel: $paymobMethod ?? PaymobPaymentMethodEnum::CARD,
                walletNumber: $walletNumber,
            );
        }

        $updatedOrder = DB::transaction(function () use ($order, $user, $paymentMethod): Order {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $this->assertPayable($lockedOrder, $user);

            $amount = round((float) $lockedOrder->total_price, 2);

            if ($paymentMethod === PaymentMethodsEnum::PAY_ORDER) {
                $balance = (float) $user->walletBalance(WalletTypeEnum::MONEY);
                if ($balance < $amount) {
                    throw ValidationException::withMessages([
                        'payment_method' => [__('Insufficient wallet balance.')],
                    ]);
                }

                $user->walletType(WalletTypeEnum::MONEY, WalletTransactionTypeEnum::WITHDRAWAL)
                    ->walletSteps($amount, withFloat: true)
                    ->walletTransactionReason(WalletTransactionReasonEnum::DEPOSIT_ORDER_AMOUNT)
                    ->walletDataAsJson([
                        'order_id' => $lockedOrder->id,
                        'order_number' => $lockedOrder->order_number,
                    ])
                    ->walletCreate();

                $lockedOrder->transactions()->create([
                    'pay_id' => (string) Str::uuid(),
                    'amount' => $amount,
                    'status' => true,
                    'paid_at' => now(),
                    'payment_method' => PaymentMethodsEnum::PAY_ORDER,
                    'transaction_reasons' => TransactionReasonEnum::PAY_ORDER,
                    'data' => [
                        'order_id' => $lockedOrder->id,
                        'order_number' => $lockedOrder->order_number,
                    ],
                ]);

                $lockedOrder = $this->orderRepository->updatePaymentStatus($lockedOrder, PaymentStatusEnum::PAID);
            } else {
                $lockedOrder->transactions()->create([
                    'pay_id' => (string) Str::uuid(),
                    'amount' => $amount,
                    'status' => false,
                    'payment_method' => $paymentMethod,
                    'transaction_reasons' => TransactionReasonEnum::PAY_ORDER,
                    'data' => [
                        'order_id' => $lockedOrder->id,
                        'order_number' => $lockedOrder->order_number,
                    ],
                ]);
            }

            return $lockedOrder->fresh(['user', 'orderItems.item', 'transactions']);
        });

        return [
            'order' => $updatedOrder,
            'payment_url' => null,
            'bill_reference' => null,
            'paymob_method' => null,
            'pay_id' => null,
        ];
    }

    /**
     * Create a pending transaction inside a short DB transaction, then call Paymob outside the DB lock.
     *
     * @return array{order: Order, payment_url: ?string, bill_reference: ?string, paymob_method: string, pay_id: string}
     */
    private function initiatePaymobOnlinePayment(
        Order $order,
        User $user,
        PaymobPaymentMethodEnum $channel,
        ?string $walletNumber = null,
    ): array {
        /** @var array{order: Order, transaction: Transaction} $prepared */
        $prepared = DB::transaction(function () use ($order, $user, $channel): array {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            $this->assertPayable($lockedOrder, $user);

            $amount = round((float) $lockedOrder->total_price, 2);

            /** @var Transaction $transaction */
            $transaction = $lockedOrder->transactions()->create([
                'pay_id' => (string) Str::uuid(),
                'amount' => $amount,
                'status' => false,
                'payment_method' => PaymentMethodsEnum::ONLINE,
                'transaction_reasons' => TransactionReasonEnum::PAY_ORDER,
                'data' => [
                    'gateway' => 'paymob',
                    'channel' => $channel->value,
                    'order_id' => $lockedOrder->id,
                    'order_number' => $lockedOrder->order_number,
                ],
            ]);

            return [
                'order' => $lockedOrder,
                'transaction' => $transaction,
            ];
        });

        /** @var Transaction $transaction */
        $transaction = $prepared['transaction'];

        try {
            $paymobResponse = $this->paymobService->initiatePayment(
                order: $prepared['order'],
                user: $user,
                merchantOrderReference: (string) $transaction->pay_id,
                channel: $channel,
                walletNumber: $walletNumber,
            );
        } catch (Throwable $exception) {
            $transaction->update([
                'status' => false,
                'pay_data' => [
                    'gateway' => 'paymob',
                    'channel' => $channel->value,
                    'initiation_error' => $exception->getMessage(),
                ],
            ]);

            throw ValidationException::withMessages([
                'payment' => [$exception->getMessage()],
            ]);
        }

        $transaction->update([
            'pay_data' => [
                'gateway' => 'paymob',
                'channel' => $paymobResponse['channel'],
                'paymob_order_id' => $paymobResponse['paymob_order_id'],
                'paymob_transaction_id' => $paymobResponse['paymob_transaction_id'],
                'bill_reference' => $paymobResponse['bill_reference'],
                'amount_cents' => $paymobResponse['amount_cents'],
                'currency' => $paymobResponse['currency'],
            ],
        ]);

        return [
            'order' => $prepared['order']->fresh(['user', 'orderItems.item', 'transactions']),
            'payment_url' => $paymobResponse['payment_url'],
            'bill_reference' => $paymobResponse['bill_reference'] !== null ? (string) $paymobResponse['bill_reference'] : null,
            'paymob_method' => $paymobResponse['channel'],
            'pay_id' => (string) $transaction->pay_id,
        ];
    }

    private function assertPayable(Order $order, User $user): void
    {
        if ((int) $order->user_id !== (int) $user->id) {
            throw new AuthorizationException(__('Unauthorized'));
        }

        if ($order->payment_status === PaymentStatusEnum::PAID) {
            throw ValidationException::withMessages([
                'order' => [__('Order is already paid.')],
            ]);
        }
    }
}
