<?php

use App\Enum\Order\PaymentStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 50)->index();
            $table->string('payment_method', 50)->nullable();
            $table->string('payment_option', 50)->nullable();
            $table->unsignedBigInteger('amount');
            $table->string('currency', 10)->default('EGP');
            $table->string('status', 30)->default(PaymentStatusEnum::PENDING->value)->index();
            $table->string('provider_reference')->unique();
            $table->string('provider_intention_id')->nullable()->index();
            $table->string('provider_order_id')->nullable()->index();
            $table->string('provider_transaction_id')->nullable()->index();
            $table->text('checkout_url')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status'], 'payments_order_id_status_index');
            $table->index(['user_id', 'status'], 'payments_user_id_status_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
