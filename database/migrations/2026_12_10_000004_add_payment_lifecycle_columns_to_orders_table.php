<?php

use App\Enum\Order\OrderStatusEnum;
use App\Enum\Order\PaymentStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'total_amount')) {
                $table->unsignedBigInteger('total_amount')->default(0)->after('total_price');
            }

            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->unsignedBigInteger('discount_amount')->default(0)->after('total_amount');
            }

            if (! Schema::hasColumn('orders', 'final_amount')) {
                $table->unsignedBigInteger('final_amount')->default(0)->after('discount_amount');
            }

            if (! Schema::hasColumn('orders', 'currency')) {
                $table->string('currency', 10)->default('EGP')->after('final_amount');
            }

            if (! Schema::hasColumn('orders', 'status')) {
                $table->string('status', 40)->default(OrderStatusEnum::WAITING_FOR_PAYMENT->value)->index()->after('currency');
            }
        });

        // Backfill existing order records into minor currency units and OrderStatusEnum.
        DB::table('orders')
            ->orderBy('id')
            ->each(function (object $order): void {
                $minorTotal = (int) round(((float) ($order->total_price ?? $order->total ?? 0)) * 100);
                $status = ($order->payment_status ?? null) === PaymentStatusEnum::PAID->value
                    ? OrderStatusEnum::CONFIRMED->value
                    : OrderStatusEnum::WAITING_FOR_PAYMENT->value;

                DB::table('orders')
                    ->where('id', $order->id)
                    ->update([
                        'total_amount' => $minorTotal,
                        'discount_amount' => 0,
                        'final_amount' => $minorTotal,
                        'currency' => 'EGP',
                        'status' => $status,
                    ]);
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'status'], 'orders_user_id_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_user_id_status_index');

            if (Schema::hasColumn('orders', 'status')) {
                $table->dropIndex('orders_status_index');
            }

            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('orders', 'total_amount') ? 'total_amount' : null,
                Schema::hasColumn('orders', 'discount_amount') ? 'discount_amount' : null,
                Schema::hasColumn('orders', 'final_amount') ? 'final_amount' : null,
                Schema::hasColumn('orders', 'currency') ? 'currency' : null,
                Schema::hasColumn('orders', 'status') ? 'status' : null,
            ]));

            if (! empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
