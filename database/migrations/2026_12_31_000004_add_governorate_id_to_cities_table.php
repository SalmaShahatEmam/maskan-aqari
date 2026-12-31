<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            if (! Schema::hasColumn('cities', 'governorate_id')) {
                $table->foreignId('governorate_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('governorates')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cities', function (Blueprint $table) {
            if (Schema::hasColumn('cities', 'governorate_id')) {
                $table->dropConstrainedForeignId('governorate_id');
            }
        });
    }
};
