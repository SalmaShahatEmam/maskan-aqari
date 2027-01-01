<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasColumn('properties', 'governorate_id')
            && Schema::hasColumn('properties', 'city_id')
            && Schema::hasColumn('cities', 'governorate_id')
        ) {
            DB::statement(
                'UPDATE properties p
                 INNER JOIN cities c ON p.city_id = c.id
                 SET p.governorate_id = c.governorate_id
                 WHERE p.governorate_id IS NULL AND c.governorate_id IS NOT NULL'
            );
        }
    }

    public function down(): void
    {
        // Data backfill migration — no destructive rollback needed.
    }
};
