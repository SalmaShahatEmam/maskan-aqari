<?php

use App\Enum\UserStatusEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('status', 20)
                ->default(UserStatusEnum::PENDING)
                ->after('is_active')
                ->index();
        });

        DB::table('employees')
            ->where('is_active', true)
            ->update(['status' => UserStatusEnum::ACTIVE]);

        DB::table('employees')
            ->where('is_active', false)
            ->update(['status' => UserStatusEnum::SUSPENDED]);
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
