<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_commission_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->unsignedInteger('months');
            $table->decimal('commission_percentage', 5, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'months'], 'company_commission_plans_company_months_unique');
            $table->index(['company_id', 'is_active'], 'company_commission_plans_company_active_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_commission_plans');
    }
};
