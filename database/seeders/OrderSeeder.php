<?php

namespace Database\Seeders;

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use App\Enum\UserTypeEnum;
use App\Models\Item;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OrderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (Item::query()->where('is_active', true)->count() < 3) {
            $this->call(ItemSeeder::class);
        }

        $items = Item::query()->where('is_active', true)->orderBy('id')->get();
        if ($items->isEmpty()) {
            $this->command?->warn('No active items found; skipping OrderSeeder.');
            return;
        }

        $primaryUser = User::query()->where('email', 'client@client.com')->first()
            ?? User::query()->firstOrCreate(
                ['email' => 'client@client.com'],
                [
                    'name' => 'client',
                    'mobile' => '0500000001',
                    'password' => '123123123',
                    'is_active' => true,
                    'type' => UserTypeEnum::INDIVIDUAL,
                ]
            );

        $secondaryUser = User::query()->firstOrCreate(
            ['email' => 'customer@example.com'],
            [
                'name' => 'Dummy Customer',
                'mobile' => '0500000002',
                'password' => '123123123',
                'is_active' => true,
                'type' => UserTypeEnum::INDIVIDUAL,
            ]
        );

        $dummyOrders = [
            [
                'order_number' => 'ORD-SEED-000001',
                'user_id' => $primaryUser->id,
                'payment_status' => PaymentStatusEnum::PAID->value,
                'notes' => 'Delivered to Riyadh site gate A',
                'lines' => [
                    ['item' => $items->get(0), 'quantity' => 10],
                    ['item' => $items->get(1 % $items->count()), 'quantity' => 4],
                ],
            ],
            [
                'order_number' => 'ORD-SEED-000002',
                'user_id' => $primaryUser->id,
                'payment_status' => PaymentStatusEnum::PENDING->value,
                'notes' => 'Awaiting payment confirmation',
                'lines' => [
                    ['item' => $items->get(2 % $items->count()), 'quantity' => 2],
                    ['item' => $items->get(3 % $items->count()), 'quantity' => 5],
                ],
            ],
            [
                'order_number' => 'ORD-SEED-000003',
                'user_id' => $secondaryUser->id,
                'payment_status' => PaymentStatusEnum::FAILED->value,
                'notes' => 'Card authorization declined',
                'lines' => [
                    ['item' => $items->get(4 % $items->count()), 'quantity' => 3],
                ],
            ],
            [
                'order_number' => 'ORD-SEED-000004',
                'user_id' => $secondaryUser->id,
                'payment_status' => PaymentStatusEnum::REFUNDED->value,
                'notes' => 'Order cancelled before dispatch and refunded',
                'lines' => [
                    ['item' => $items->get(0), 'quantity' => 6],
                    ['item' => $items->get(2 % $items->count()), 'quantity' => 1],
                ],
            ],
        ];

        $created = 0;

        DB::transaction(function () use ($dummyOrders, &$created): void {
            foreach ($dummyOrders as $orderDefinition) {
                if (Order::withTrashed()->where('order_number', $orderDefinition['order_number'])->exists()) {
                    continue;
                }

                $orderItems = [];
                $orderTotalPrice = 0.0;

                foreach ($orderDefinition['lines'] as $line) {
                    /** @var Item|null $item */
                    $item = $line['item'];
                    if (! $item) {
                        continue;
                    }

                    $quantity = (int) $line['quantity'];
                    $unitPrice = round((float) $item->price, 2);
                    $lineTotal = round($unitPrice * $quantity, 2);
                    $orderTotalPrice = round($orderTotalPrice + $lineTotal, 2);

                    $orderItems[] = [
                        'item_id' => $item->id,
                        'quantity' => $quantity,
                        'price' => $unitPrice,
                        'total_price' => $lineTotal,
                    ];
                }

                if (empty($orderItems)) {
                    continue;
                }

                $totalMinor = (int) round($orderTotalPrice * 100);
                $orderStatus = $orderDefinition['payment_status'] === PaymentStatusEnum::PAID->value
                    ? OrderStatusEnum::CONFIRMED->value
                    : OrderStatusEnum::WAITING_FOR_PAYMENT->value;

                $order = Order::query()->create([
                    'order_number' => $orderDefinition['order_number'],
                    'user_id' => $orderDefinition['user_id'],
                    'sub_total' => $orderTotalPrice,
                    'tax' => 0,
                    'total' => $orderTotalPrice,
                    'total_price' => $orderTotalPrice,
                    'total_amount' => $totalMinor,
                    'discount_amount' => 0,
                    'final_amount' => $totalMinor,
                    'currency' => 'EGP',
                    'status' => $orderStatus,
                    'payment_status' => $orderDefinition['payment_status'],
                    'notes' => $orderDefinition['notes'],
                ]);

                $order->orderItems()->createMany($orderItems);
                $created++;
            }
        });

        $this->command?->info("Orders seeded. Created: {$created}.");
    }
}
