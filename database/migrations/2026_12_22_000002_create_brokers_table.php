<?php

use App\Enum\ProviderApprovalStatusEnum;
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
        Schema::create('brokers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('name');
            $table->string('mobile')->index();
            $table->string('country_code', 10);
            $table->string('whatsapp');
            $table->string('whatsapp_country_code', 10);
            $table->string('email')->nullable();
            $table->string('identity_type')->index();
            $table->string('approval_status')->default(ProviderApprovalStatusEnum::REVIEW)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('brokers');
    }
};
