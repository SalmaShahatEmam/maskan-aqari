<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('compounds', function (Blueprint $table) {
            if (! Schema::hasColumn('compounds', 'governorate_id')) {
                $table->foreignId('governorate_id')
                    ->nullable()
                    ->after('name')
                    ->constrained('governorates')
                    ->nullOnDelete();
            }
        });

        Schema::table('properties', function (Blueprint $table) {
            if (! Schema::hasColumn('properties', 'governorate_id')) {
                $table->foreignId('governorate_id')
                    ->nullable()
                    ->after('description')
                    ->constrained('governorates')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('compounds', function (Blueprint $table) {
            if (Schema::hasColumn('compounds', 'governorate_id')) {
                $table->dropConstrainedForeignId('governorate_id');
            }
        });

        Schema::table('properties', function (Blueprint $table) {
            if (Schema::hasColumn('properties', 'governorate_id')) {
                $table->dropConstrainedForeignId('governorate_id');
            }
        });
    }
};
