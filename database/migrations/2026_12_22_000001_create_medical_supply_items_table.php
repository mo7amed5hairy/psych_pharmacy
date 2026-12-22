<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('medical_supply_items')) {
            Schema::create('medical_supply_items', function (Blueprint $table) {
                $table->id();
                $table->longText('item_name');
                $table->string('unit', 100)->nullable();
                $table->string('statement', 50)->nullable(); // محلي / مستورد / شام-بونص
                $table->decimal('vat_percent', 5, 2)->default(14.00);
                $table->decimal('unit_price', 14, 4)->default(0);
                $table->decimal('final_price', 14, 4)->default(0);
                $table->string('stock_type', 150)->nullable();
                $table->string('bonus', 100)->nullable();
                $table->string('department', 150)->nullable();
                $table->string('supply_month', 20)->nullable(); // e.g. Nov2026 / Dec 2026
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_supply_items');
    }
};
