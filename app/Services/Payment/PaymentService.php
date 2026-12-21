<?php

namespace App\Services\Payment;

use App\Enum\Transaction\PaymobPaymentMethodEnum;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payment\Providers\PaymobService;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(protected PaymobService $paymobService)
    {
    }

    public function assertMethodSupported(string $provider, string $paymentMethod): void
    {
        if ($provider !== 'paymob') {
            throw ValidationException::withMessages([
                'provider' => [__('Unsupported payment provider.')],
            ]);
        }

        $configuredMethods = $this->paymobService->getConfiguredMethods();
        if (! in_array($paymentMethod, $configuredMethods, true)) {
            throw ValidationException::withMessages([
                'payment_method' => [__('The selected Paymob payment method is not configured or available.')],
            ]);
        }
    }

    /**
     * Initiate a payment attempt with the selected provider.
     *
     * @return array<string, mixed>
     */
    public function initiate(Payment $payment, Order $order, User $user): array
    {
        $this->assertMethodSupported((string) $payment->provider, (string) $payment->payment_method);

        return match ($payment->provider) {
            'paymob' => $this->paymobService->createIntention($payment, $order, $user),
            default => throw ValidationException::withMessages([
                'provider' => [__('Unsupported payment provider.')],
            ]),
        };
    }

    /**
     * Return configured payment providers and methods from merchant configuration.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSupportedProviders(): array
    {
        $configuredMethods = $this->paymobService->getConfiguredMethods();
        $methods = [];

        if (in_array(PaymobPaymentMethodEnum::CARD->value, $configuredMethods, true)) {
            $methods[] = [
                'key' => PaymobPaymentMethodEnum::CARD->value,
                'label' => __('Card (Visa / Mastercard)'),
                'options' => ['visa_mastercard', 'meeza'],
            ];
        }

        if (in_array(PaymobPaymentMethodEnum::WALLET->value, $configuredMethods, true)) {
            $methods[] = [
                'key' => PaymobPaymentMethodEnum::WALLET->value,
                'label' => __('Mobile Wallet'),
                'options' => ['vodafone_cash', 'orange_cash', 'etisalat_cash', 'we_pay'],
            ];
        }

        return [
            [
                'provider' => 'paymob',
                'label' => __('Paymob'),
                'methods' => $methods,
            ],
        ];
    }
}
