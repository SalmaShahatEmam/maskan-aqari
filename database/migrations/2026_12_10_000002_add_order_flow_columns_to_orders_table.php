<?php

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
            if (! Schema::hasColumn('orders', 'order_number')) {
                $table->string('order_number')->nullable()->unique()->after('id');
            }

            if (! Schema::hasColumn('orders', 'total_price')) {
                $table->decimal('total_price', 12, 2)->default(0)->after('total');
            }

            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status')->default(PaymentStatusEnum::PENDING->value)->index()->after('total_price');
            }

            if (! Schema::hasColumn('orders', 'notes')) {
                $table->text('notes')->nullable()->after('payment_status');
            }

            if (! Schema::hasColumn('orders', 'deleted_at')) {
                $table->softDeletes();
            }
        });

        // Backfill total_price and order_number for any pre-existing orders rows.
        DB::table('orders')
            ->whereNull('order_number')
            ->orderBy('id')
            ->each(function (object $order): void {
                DB::table('orders')
                    ->where('id', $order->id)
                    ->update([
                        'order_number' => sprintf('ORD-LEGACY-%06d', $order->id),
                        'total_price' => $order->total ?? 0,
                    ]);
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['user_id', 'payment_status'], 'orders_user_id_payment_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_user_id_payment_status_index');

            if (Schema::hasColumn('orders', 'deleted_at')) {
                $table->dropSoftDeletes();
            }

            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('orders', 'order_number') ? 'order_number' : null,
                Schema::hasColumn('orders', 'total_price') ? 'total_price' : null,
                Schema::hasColumn('orders', 'payment_status') ? 'payment_status' : null,
                Schema::hasColumn('orders', 'notes') ? 'notes' : null,
            ]));

            if (! empty($columnsToDrop)) {
                if (in_array('order_number', $columnsToDrop, true)) {
                    $table->dropUnique('orders_order_number_unique');
                }
                if (in_array('payment_status', $columnsToDrop, true)) {
                    $table->dropIndex('orders_payment_status_index');
                }
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
