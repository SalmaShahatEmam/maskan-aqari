<?php

namespace App\Services\Payment\Providers;

use App\Enum\Transaction\PaymobPaymentMethodEnum;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymobService
{
    /**
     * Create a Paymob v1 Payment Intention and return Unified Checkout details.
     *
     * @return array{
     *     provider_intention_id: string,
     *     provider_order_id: string,
     *     client_secret: string,
     *     checkout_url: string,
     *     payment_method: string,
     *     amount: int,
     *     currency: string,
     *     gateway_response: array<string, mixed>
     * }
     */
    public function createIntention(Payment $payment, Order $order, User $user): array
    {
        $secretKey = (string) config('services.paymob.secret_key', config('services.paymob.api_key', ''));
        $publicKey = (string) config('services.paymob.public_key', '');
        $method = (string) ($payment->payment_method ?: PaymobPaymentMethodEnum::CARD->value);
        $integrationId = $this->resolveIntegrationId($method);

        if ($secretKey === '' || $publicKey === '') {
            throw new RuntimeException(__('Paymob credentials are not configured.'));
        }

        if ($integrationId === '') {
            throw new RuntimeException(__('Selected Paymob payment method is not configured.'));
        }

        $order->loadMissing(['orderItems.item', 'user.city']);

        $amountMinor = (int) $payment->amount;
        if ($amountMinor <= 0) {
            throw new RuntimeException(__('Payment amount must be greater than zero.'));
        }

        $billingData = $this->buildBillingData($user);
        $itemsPayload = $this->buildIntentionItems($order, $amountMinor);

        $notificationUrl = (string) (config('services.paymob.notification_url') ?: url('/api/v1/webhooks/paymob'));
        $redirectionUrl = (string) (config('services.paymob.redirection_url') ?: url('/payment/paymob/callback'));

        $payload = [
            'amount' => $amountMinor,
            'currency' => strtoupper((string) $payment->currency),
            'payment_methods' => [(int) $integrationId],
            'items' => $itemsPayload,
            'billing_data' => $billingData,
            'customer' => [
                'first_name' => $billingData['first_name'],
                'last_name' => $billingData['last_name'],
                'email' => $billingData['email'],
                'extras' => [
                    'user_id' => $user->id,
                    'order_id' => $order->id,
                ],
            ],
            'special_reference' => $payment->provider_reference,
            'notification_url' => $notificationUrl,
            'redirection_url' => $redirectionUrl,
            'extras' => [
                'order_id' => $order->id,
                'payment_id' => $payment->id,
                'payment_option' => $payment->payment_option,
            ],
        ];

        $response = $this->intentionClient($secretKey)->post('/v1/intention/', $payload);

        if (! $response->successful()) {
            $errorDetail = $response->json('detail')
                ?? $response->json('message')
                ?? __('Failed to create Paymob payment intention.');
            throw new RuntimeException(is_string($errorDetail) ? $errorDetail : __('Failed to create Paymob payment intention.'));
        }

        $body = $response->json() ?? [];
        $clientSecret = (string) ($body['client_secret'] ?? '');
        $intentionId = (string) ($body['id'] ?? '');
        $intentionOrderId = (string) ($body['intention_order_id'] ?? '');

        if ($clientSecret === '' || $intentionId === '') {
            throw new RuntimeException(__('Paymob returned an incomplete intention response.'));
        }

        return [
            'provider_intention_id' => $intentionId,
            'provider_order_id' => $intentionOrderId,
            'client_secret' => $clientSecret,
            'checkout_url' => $this->buildUnifiedCheckoutUrl($publicKey, $clientSecret),
            'payment_method' => $method,
            'amount' => $amountMinor,
            'currency' => strtoupper((string) $payment->currency),
            'gateway_response' => [
                'id' => $intentionId,
                'intention_order_id' => $intentionOrderId,
                'special_reference' => $body['special_reference'] ?? $payment->provider_reference,
                'status' => $body['status'] ?? null,
                'confirmed' => $body['confirmed'] ?? null,
                'created' => $body['created'] ?? null,
                'intention_detail' => $body['intention_detail'] ?? null,
            ],
        ];
    }

    /**
     * Check which Paymob payment methods have configured integration IDs.
     *
     * @return array<int, string>
     */
    public function getConfiguredMethods(): array
    {
        $configured = [];

        foreach ([PaymobPaymentMethodEnum::CARD->value, PaymobPaymentMethodEnum::WALLET->value] as $method) {
            if ($this->resolveIntegrationId($method) !== '') {
                $configured[] = $method;
            }
        }

        return $configured;
    }

    public function resolveIntegrationId(string $method): string
    {
        $configured = config("services.paymob.integrations.{$method}");
        if (! empty($configured)) {
            return (string) $configured;
        }

        if ($method === PaymobPaymentMethodEnum::CARD->value) {
            return (string) config('services.paymob.integration_id', '');
        }

        return '';
    }

    /**
     * Verify Paymob callback HMAC SHA-512 signature across the 20 documented transaction fields.
     */
    public function verifyHmac(array $payload, ?string $receivedHmac): bool
    {
        $hmacSecret = (string) config('services.paymob.hmac_secret', '');
        if ($hmacSecret === '' || ! is_string($receivedHmac) || $receivedHmac === '') {
            return false;
        }

        $source = isset($payload['obj']) && is_array($payload['obj']) ? $payload['obj'] : $payload;

        $orderedValues = [
            data_get($source, 'amount_cents'),
            data_get($source, 'created_at'),
            data_get($source, 'currency'),
            data_get($source, 'error_occured'),
            data_get($source, 'has_parent_transaction'),
            data_get($source, 'id'),
            data_get($source, 'integration_id'),
            data_get($source, 'is_3d_secure'),
            data_get($source, 'is_auth'),
            data_get($source, 'is_capture'),
            data_get($source, 'is_refunded'),
            data_get($source, 'is_standalone_payment'),
            data_get($source, 'is_voided'),
            data_get($source, 'order.id', data_get($source, 'order')),
            data_get($source, 'owner'),
            data_get($source, 'pending'),
            data_get($source, 'source_data.pan', data_get($source, 'source_data_pan')),
            data_get($source, 'source_data.sub_type', data_get($source, 'source_data_sub_type')),
            data_get($source, 'source_data.type', data_get($source, 'source_data_type')),
            data_get($source, 'success'),
        ];

        $concatenated = implode('', array_map(function (mixed $value): string {
            if (is_bool($value)) {
                return $value ? 'true' : 'false';
            }

            return (string) ($value ?? '');
        }, $orderedValues));

        $calculatedHmac = hash_hmac('sha512', $concatenated, $hmacSecret);

        return hash_equals($calculatedHmac, strtolower($receivedHmac));
    }

    private function buildUnifiedCheckoutUrl(string $publicKey, string $clientSecret): string
    {
        $checkoutBaseUrl = rtrim((string) config('services.paymob.checkout_base_url', 'https://accept.paymob.com'), '/');

        return sprintf(
            '%s/unifiedcheckout/?publicKey=%s&clientSecret=%s',
            $checkoutBaseUrl,
            urlencode($publicKey),
            urlencode($clientSecret)
        );
    }

    private function buildBillingData(User $user): array
    {
        $nameParts = preg_split('/\s+/', trim((string) $user->name), 2) ?: [];
        $firstName = $nameParts[0] ?? 'Customer';
        $lastName = $nameParts[1] ?? $firstName;
        $cityName = $user->city?->name;

        return [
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
        ];
    }

    /**
     * Ensure Paymob Intention items match the exact final order amount in minor units.
     *
     * @return array<int, array{name: string, amount: int, description: string, quantity: int}>
     */
    private function buildIntentionItems(Order $order, int $expectedAmountMinor): array
    {
        if ((int) $order->discount_amount > 0 || $order->orderItems->isEmpty()) {
            return [
                [
                    'name' => 'Order ' . ($order->order_number ?: '#' . $order->id),
                    'amount' => $expectedAmountMinor,
                    'description' => 'Order payment',
                    'quantity' => 1,
                ],
            ];
        }

        $items = $order->orderItems->map(function ($orderItem): array {
            $itemName = $orderItem->item?->getTranslation('name', 'en')
                ?? $orderItem->item?->name
                ?? ('Item #' . $orderItem->item_id);

            return [
                'name' => is_string($itemName) ? $itemName : ('Item #' . $orderItem->item_id),
                'amount' => (int) round(((float) $orderItem->price) * 100),
                'description' => 'Order item #' . $orderItem->item_id,
                'quantity' => (int) $orderItem->quantity,
            ];
        })->values()->all();

        $itemsTotal = array_sum(array_map(
            fn (array $item): int => $item['amount'] * $item['quantity'],
            $items
        ));

        if ($itemsTotal !== $expectedAmountMinor) {
            return [
                [
                    'name' => 'Order ' . ($order->order_number ?: '#' . $order->id),
                    'amount' => $expectedAmountMinor,
                    'description' => 'Order payment',
                    'quantity' => 1,
                ],
            ];
        }

        return $items;
    }

    private function intentionClient(string $secretKey): PendingRequest
    {
        $baseUrl = rtrim((string) config('services.paymob.intention_base_url', 'https://accept.paymob.com'), '/');

        return Http::baseUrl($baseUrl)
            ->withHeaders([
                'Authorization' => 'Token ' . $secretKey,
            ])
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('services.paymob.timeout', 30));
    }
}
