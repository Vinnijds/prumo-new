<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Posição do endereço buscada uma vez, em segundo plano (field-services:geocode-locations), e guardada.
 * geocode_tried_at: última tentativa; geocode_not_found: o mapa respondeu que não achou (não tenta de novo).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_locations', function (Blueprint $table) {
            $table->timestamp('geocode_tried_at')->nullable();
            $table->boolean('geocode_not_found')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('service_locations', function (Blueprint $table) {
            $table->dropColumn(['geocode_tried_at', 'geocode_not_found']);
        });
    }
};
