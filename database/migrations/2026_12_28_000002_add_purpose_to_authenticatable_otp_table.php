<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('authenticatable_otp', function (Blueprint $table) {
            $table->string('purpose', 32)->default('email_verification')->after('code');
            $table->index(
                ['authenticatable_type', 'authenticatable_id', 'purpose', 'active'],
                'authenticatable_otp_lookup_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('authenticatable_otp', function (Blueprint $table) {
            $table->dropIndex('authenticatable_otp_lookup_index');
            $table->dropColumn('purpose');
        });
    }
};
