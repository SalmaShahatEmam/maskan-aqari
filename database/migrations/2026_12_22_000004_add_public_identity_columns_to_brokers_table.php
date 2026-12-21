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
        Schema::table('brokers', function (Blueprint $table) {
            if (!Schema::hasColumn('brokers', 'public_identity_type')) {
                $table->string('public_identity_type')->default('real')->after('identity_type')->index();
            }
            if (!Schema::hasColumn('brokers', 'display_name')) {
                $table->string('display_name')->nullable()->after('public_identity_type');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('brokers', function (Blueprint $table) {
            $columnsToDrop = array_values(array_filter([
                Schema::hasColumn('brokers', 'public_identity_type') ? 'public_identity_type' : null,
                Schema::hasColumn('brokers', 'display_name') ? 'display_name' : null,
            ]));

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
