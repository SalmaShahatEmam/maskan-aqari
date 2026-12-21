<?php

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
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'company_id')) {
                $table->foreignId('company_id')->nullable()->after('type')->constrained('companies')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'city_id')) {
                $table->foreignId('city_id')->nullable()->after('company_id')->constrained('cities')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'location_id')) {
                $table->foreignId('location_id')->nullable()->after('city_id')->constrained('locations')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'address')) {
                $table->string('address')->nullable()->after('location_id');
            }
            if (!Schema::hasColumn('users', 'whatsapp')) {
                $table->string('whatsapp')->nullable()->after('mobile');
            }
            if (!Schema::hasColumn('users', 'whatsapp_country_code')) {
                $table->string('whatsapp_country_code')->nullable()->after('whatsapp');
            }
            if (!Schema::hasColumn('users', 'approval_status')) {
                $table->string('approval_status')->nullable()->after('status');
            }
            if (!Schema::hasColumn('users', 'identity_type')) {
                $table->string('identity_type')->nullable()->after('approval_status');
            }
            if (!Schema::hasColumn('users', 'public_identity_type')) {
                $table->string('public_identity_type')->nullable()->after('identity_type');
            }
            if (!Schema::hasColumn('users', 'display_name')) {
                $table->string('display_name')->nullable()->after('public_identity_type');
            }

            $table->string('password')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'company_id')) {
                $table->dropConstrainedForeignId('company_id');
            }
            if (Schema::hasColumn('users', 'city_id')) {
                $table->dropConstrainedForeignId('city_id');
            }
            if (Schema::hasColumn('users', 'location_id')) {
                $table->dropConstrainedForeignId('location_id');
            }
            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('users', 'address') ? 'address' : null,
                Schema::hasColumn('users', 'whatsapp') ? 'whatsapp' : null,
                Schema::hasColumn('users', 'whatsapp_country_code') ? 'whatsapp_country_code' : null,
                Schema::hasColumn('users', 'identity_type') ? 'identity_type' : null,
                Schema::hasColumn('users', 'public_identity_type') ? 'public_identity_type' : null,
                Schema::hasColumn('users', 'display_name') ? 'display_name' : null,
                Schema::hasColumn('users', 'approval_status') ? 'approval_status' : null,
            ]));
            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
