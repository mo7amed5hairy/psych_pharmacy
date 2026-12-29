<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('medical_supply_stores')) {
            Schema::create('medical_supply_stores', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150)->unique();
                $table->timestamps();
            });
        }

        $stores = [
            'مخزن امبولات',
            'مخزن مضادات حيوية',
            'مخزن الأورام',
            'مخزن الاقراص',
            'مخزن غيارات طبيه',
            'مخزن غيارات طبيه معقمه',
            'مخزن الطب النفسي',
            'مخزن الكيماويات',
            'مخزن متنوعات الاقراص',
            'مخزن متنوعات الامبولات',
            'مخزن المحاليل',
        ];

        foreach ($stores as $name) {
            DB::table('medical_supply_stores')->insertOrIgnore([
                'name' => $name,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_supply_stores');
    }
};
