<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dados do veículo do profissional, para estimar o custo de combustível do deslocamento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('vehicle_km_per_liter', 5, 2)->nullable();
            $table->decimal('fuel_price_per_liter', 6, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['vehicle_km_per_liter', 'fuel_price_per_liter']);
        });
    }
};
