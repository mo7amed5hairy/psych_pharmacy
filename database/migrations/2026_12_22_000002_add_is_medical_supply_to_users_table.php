<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_medical_supply')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_medical_supply')->nullable()->default(null)->after('employee_code');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'is_medical_supply')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_medical_supply');
            });
        }
    }
};
