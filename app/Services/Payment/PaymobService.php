<?php

namespace App\Services\Payment;

use App\Enum\Transaction\PaymobPaymentMethodEnum;
use App\Models\Order;
use App\Models\User;
use App\Services\Payment\Providers\PaymobService as BasePaymobService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymobService extends BasePaymobService
{
    public function initiatePayment(
        Order $order,
        User $user,
        string $merchantOrderReference,
        PaymobPaymentMethodEnum $channel = PaymobPaymentMethodEnum::CARD,
        ?string $walletNumber = null,
    ): array {
        $apiKey = (string) config('services.paymob.api_key');
        $integrationId = $this->resolveIntegrationId($channel->value);
        $currency = (string) config('services.paymob.currency', 'EGP');

        if ($apiKey === '' || $integrationId === '') {
            throw new RuntimeException(__('Paymob payment channel is not configured.'));
        }

        if ($channel === PaymobPaymentMethodEnum::CARD && (string) config('services.paymob.iframe_id') === '') {
            throw new RuntimeException(__('Paymob iframe_id is not configured.'));
        }

        if ($channel === PaymobPaymentMethodEnum::WALLET && empty($walletNumber)) {
            throw new RuntimeException(__('Wallet mobile number is required for mobile wallet payments.'));
        }

        $order->loadMissing(['orderItems.item', 'user.city']);

        $amountCents = (int) round(((float) $order->total_price) * 100);
        if ($amountCents <= 0) {
            throw new RuntimeException(__('Order amount must be greater than zero.'));
        }

        $authToken = $this->authenticate($apiKey);
        $paymobOrderId = $this->registerOrder($authToken, $order, $amountCents, $currency, $merchantOrderReference);
        $paymentToken = $this->createPaymentKey($authToken, $paymobOrderId, $amountCents, $currency, $integrationId, $user);

        $baseResult = [
            'channel' => $channel->value,
            'paymob_order_id' => $paymobOrderId,
            'payment_token' => $paymentToken,
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'payment_url' => null,
            'bill_reference' => null,
            'paymob_transaction_id' => null,
        ];

        if ($channel === PaymobPaymentMethodEnum::CARD) {
            $iframeId = (string) config('services.paymob.iframe_id');
            $baseResult['payment_url'] = $this->buildIframeUrl($iframeId, $paymentToken);

            return $baseResult;
        }

        $source = $channel === PaymobPaymentMethodEnum::WALLET
            ? ['identifier' => (string) $walletNumber, 'subtype' => 'WALLET']
            : ['identifier' => 'AGGREGATOR', 'subtype' => 'AGGREGATOR'];

        $payResponse = $this->payWithSource($paymentToken, $source);

        $baseResult['paymob_transaction_id'] = isset($payResponse['id']) ? (int) $payResponse['id'] : null;
        $baseResult['payment_url'] = $payResponse['redirect_url']
            ?? $payResponse['iframe_redirection_url']
            ?? null;
        $baseResult['bill_reference'] = data_get($payResponse, 'data.bill_reference');

        return $baseResult;
    }

    private function authenticate(string $apiKey): string
    {
        $response = $this->client()->post('/auth/tokens', [
            'api_key' => $apiKey,
        ]);

        if (! $response->successful() || ! $response->json('token')) {
            throw new RuntimeException(__('Failed to authenticate with Paymob.'));
        }

        return (string) $response->json('token');
    }

    private function registerOrder(
        string $authToken,
        Order $order,
        int $amountCents,
        string $currency,
        string $merchantOrderReference
    ): int {
        $items = $order->orderItems->map(function ($orderItem): array {
            $itemName = $orderItem->item?->getTranslation('name', 'en')
                ?? $orderItem->item?->name
                ?? ('Item #' . $orderItem->item_id);

            return [
                'name' => is_string($itemName) ? $itemName : ('Item #' . $orderItem->item_id),
                'amount_cents' => (int) round(((float) $orderItem->price) * 100),
                'description' => 'Order item #' . $orderItem->item_id,
                'quantity' => (int) $orderItem->quantity,
            ];
        })->values()->all();

        $response = $this->client()->post('/ecommerce/orders', [
            'auth_token' => $authToken,
            'delivery_needed' => 'false',
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'merchant_order_id' => $merchantOrderReference,
            'items' => $items,
        ]);

        if (! $response->successful() || ! $response->json('id')) {
            throw new RuntimeException(__('Failed to register order with Paymob.'));
        }

        return (int) $response->json('id');
    }

    private function createPaymentKey(
        string $authToken,
        int $paymobOrderId,
        int $amountCents,
        string $currency,
        string $integrationId,
        User $user
    ): string {
        $nameParts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
        $firstName = $nameParts[0] ?? 'Customer';
        $lastName = $nameParts[1] ?? $firstName;
        $cityName = $user->city?->name;

        $response = $this->client()->post('/acceptance/payment_keys', [
            'auth_token' => $authToken,
            'amount_cents' => $amountCents,
            'expiration' => 3600,
            'order_id' => $paymobOrderId,
            'billing_data' => [
                'apartment' => 'NA',
                'email' => $user->email ?: 'customer@example.com',
                'floor' => 'NA',
                'first_name' => $firstName,
                'street' => 'NA',
                'building' => 'NA',
                'phone_number' => (string) ($user->mobile ?: '+201000000000'),
                'shipping_method' => 'NA',
                'postal_code' => 'NA',
                'city' => is_string($cityName) && $cityName !== '' ? $cityName : 'Cairo',
                'country' => 'EG',
                'last_name' => $lastName,
                'state' => 'NA',
            ],
            'currency' => $currency,
            'integration_id' => (int) $integrationId,
            'lock_order_when_paid' => 'false',
        ]);

        if (! $response->successful() || ! $response->json('token')) {
            throw new RuntimeException(__('Failed to create Paymob payment key.'));
        }

        return (string) $response->json('token');
    }

    /**
     * Execute Paymob source payment step for Mobile Wallets or Kiosk/Aggregator.
     */
    private function payWithSource(string $paymentToken, array $source): array
    {
        $response = $this->client()->post('/acceptance/payments/pay', [
            'source' => $source,
            'payment_token' => $paymentToken,
        ]);

        if (! $response->successful()) {
            $detail = $response->json('detail') ?? $response->json('message') ?? __('Failed to execute Paymob payment request.');
            throw new RuntimeException((string) $detail);
        }

        return $response->json() ?? [];
    }

    private function buildIframeUrl(string $iframeId, string $paymentToken): string
    {
        return sprintf(
            '%s/acceptance/iframes/%s?payment_token=%s',
            $this->baseUrl(),
            $iframeId,
            urlencode($paymentToken)
        );
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl($this->baseUrl())
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.paymob.timeout', 30));
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.paymob.base_url', 'https://accept.paymob.com/api'), '/');
    }
}
