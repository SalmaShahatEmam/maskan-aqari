<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('privacy_policy_sections', function (Blueprint $table) {
            $table->id();
            $table->json('title');
            $table->json('content');
            $table->string('icon', 100)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order'], 'privacy_policy_sections_active_sort_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('privacy_policy_sections');
    }
};
