<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (! Schema::hasColumn('properties', 'compound_id')) {
                $table->foreignId('compound_id')
                    ->nullable()
                    ->after('location_id')
                    ->constrained('compounds')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('properties', 'property_code')) {
                $table->string('property_code', 100)
                    ->nullable()
                    ->after('title')
                    ->index();
            }

            if (! Schema::hasColumn('properties', 'door_password')) {
                $table->string('door_password', 100)
                    ->nullable()
                    ->after('building_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            if (Schema::hasColumn('properties', 'compound_id')) {
                $table->dropConstrainedForeignId('compound_id');
            }

            if (Schema::hasColumn('properties', 'property_code')) {
                $table->dropColumn('property_code');
            }

            if (Schema::hasColumn('properties', 'door_password')) {
                $table->dropColumn('door_password');
            }
        });
    }
};
