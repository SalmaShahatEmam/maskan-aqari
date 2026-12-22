<?php

use App\Enum\AvailabilityTypeEnum;
use App\Enum\PropertyStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->morphs('publisher');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Step 1: Basic info
            $table->string('title');
            $table->string('property_type')->index();
            $table->text('description')->nullable();

            // Step 2: Location
            $table->foreignId('city_id')->nullable()->constrained('cities')->nullOnDelete();
            $table->foreignId('location_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('compound_name')->nullable();
            $table->string('district')->index();
            $table->string('building_number')->nullable();
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            // Step 2: Specs
            $table->decimal('area_size', 10, 2);
            $table->unsignedTinyInteger('bedrooms')->index();
            $table->unsignedTinyInteger('bathrooms');
            $table->unsignedTinyInteger('reception_rooms')->nullable();
            $table->smallInteger('floor')->nullable();
            $table->string('finishing_type')->nullable()->index();

            // Step 2: Availability
            $table->string('availability_type')->default(AvailabilityTypeEnum::AVAILABLE_NOW->value)->index();
            $table->date('available_from')->nullable();
            $table->date('available_to')->nullable();

            // Step 3: Pricing & featuring
            $table->decimal('weekly_price', 12, 2)->nullable();
            $table->decimal('monthly_price', 12, 2)->nullable()->index();
            $table->decimal('yearly_price', 12, 2)->nullable();
            $table->decimal('commission', 12, 2)->nullable();
            $table->string('currency', 10)->default('EGP');
            $table->boolean('is_featured')->default(false)->index();

            // Status
            $table->string('status')->default(PropertyStatusEnum::PUBLISHED->value)->index();
            $table->boolean('is_active')->default(true)->index();

            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
