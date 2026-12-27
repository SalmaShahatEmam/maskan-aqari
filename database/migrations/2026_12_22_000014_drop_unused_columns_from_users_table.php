<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [
                'nationality',
                'gender',
                'date_of_birth',
                'nationalId',
                'mobile_change',
                'whatsapp',
                'whatsapp_country_code',
                'address',
                'iso_code',
                'country_code',
            ];

            $existing = array_values(array_filter(
                $columns,
                fn (string $col) => Schema::hasColumn('users', $col)
            ));

            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'nationality')) {
                $table->string('nationality')->nullable()->after('mobile');
            }
            if (!Schema::hasColumn('users', 'gender')) {
                $table->string('gender')->nullable()->after('nationality');
            }
            if (!Schema::hasColumn('users', 'date_of_birth')) {
                $table->date('date_of_birth')->nullable()->after('gender');
            }
            if (!Schema::hasColumn('users', 'nationalId')) {
                $table->string('nationalId')->nullable()->after('date_of_birth');
            }
            if (!Schema::hasColumn('users', 'mobile_change')) {
                $table->string('mobile_change')->nullable()->after('mobile');
            }
            if (!Schema::hasColumn('users', 'whatsapp')) {
                $table->string('whatsapp')->nullable()->after('mobile');
            }
            if (!Schema::hasColumn('users', 'whatsapp_country_code')) {
                $table->string('whatsapp_country_code')->nullable()->after('whatsapp');
            }
            if (!Schema::hasColumn('users', 'address')) {
                $table->string('address')->nullable()->after('location_id');
            }
            if (!Schema::hasColumn('users', 'iso_code')) {
                $table->string('iso_code')->nullable();
            }
            if (!Schema::hasColumn('users', 'country_code')) {
                $table->string('country_code')->nullable();
            }
        });
    }
};
