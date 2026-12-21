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
            $columnsToDrop = array_values(array_filter([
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

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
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
        });
    }
};
