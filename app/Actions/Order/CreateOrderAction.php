<?php

namespace App\Actions\Order;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use App\Repositories\Contracts\OrderContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateOrderAction
{
    public function __construct(protected OrderContract $orderRepository)
    {
    }

    /**
     * Create an order for the given user using server-verified item prices.
     *
     * @param array<int, array{item_id: int, quantity: int}> $itemsPayload
     */
    public function handle(User $user, array $itemsPayload, ?string $notes = null): Order
    {
        return DB::transaction(function () use ($user, $itemsPayload, $notes): Order {
            $quantitiesByItemId = [];
            foreach ($itemsPayload as $entry) {
                $itemId = (int) $entry['item_id'];
                $quantity = (int) $entry['quantity'];
                $quantitiesByItemId[$itemId] = ($quantitiesByItemId[$itemId] ?? 0) + $quantity;
            }

            if (empty($quantitiesByItemId)) {
                throw ValidationException::withMessages([
                    'items' => [__('Order must contain at least one item.')],
                ]);
            }

            $itemIds = array_keys($quantitiesByItemId);
            $items = Item::query()
                ->whereIn('id', $itemIds)
                ->where('is_active', true)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($items->count() !== count($itemIds)) {
                throw ValidationException::withMessages([
                    'items' => [__('One or more selected items are unavailable.')],
                ]);
            }

            $orderItemsData = [];
            $totalAmountMinor = 0;

            foreach ($quantitiesByItemId as $itemId => $quantity) {
                /** @var Item $item */
                $item = $items->get($itemId);
                $unitMinor = (int) round(((float) $item->price) * 100);
                $lineMinor = $unitMinor * $quantity;
                $totalAmountMinor += $lineMinor;

                $unitPrice = round($unitMinor / 100, 2);
                $lineTotalPrice = round($lineMinor / 100, 2);

                $orderItemsData[] = [
                    'item_id' => $item->id,
                    'quantity' => $quantity,
                    'price' => $unitPrice,
                    'total_price' => $lineTotalPrice,
                ];
            }

            $discountAmountMinor = 0;
            $finalAmountMinor = max(0, $totalAmountMinor - $discountAmountMinor);
            $finalPriceMajor = round($finalAmountMinor / 100, 2);
            $currency = strtoupper((string) config('services.paymob.currency', 'EGP'));

            /** @var Order $order */
            $order = $this->orderRepository->create([
                'order_number' => 'TMP-' . Str::uuid(),
                'user_id' => $user->id,
                'sub_total' => $finalPriceMajor,
                'tax' => 0,
                'total' => $finalPriceMajor,
                'total_price' => $finalPriceMajor,
                'total_amount' => $totalAmountMinor,
                'discount_amount' => $discountAmountMinor,
                'final_amount' => $finalAmountMinor,
                'currency' => $currency,
                'status' => OrderStatusEnum::WAITING_FOR_PAYMENT->value,
                'payment_status' => PaymentStatusEnum::PENDING->value,
                'notes' => $notes,
            ]);

            $orderNumber = sprintf('ORD-%s-%06d', now()->format('Ymd'), $order->id);
            $order = $this->orderRepository->update($order, [
                'order_number' => $orderNumber,
            ]);

            $order->orderItems()->createMany($orderItemsData);

            return $order->fresh(['user', 'orderItems.item']);
        });
    }
}
