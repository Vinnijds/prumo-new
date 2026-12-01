<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ponto no mapa do endereço do cadastro (cliente e profissional) e endereço estruturado da empresa.
 * O ponto do cliente vai para as novas solicitações; o do profissional (ou da empresa) é a partida padrão
 * do cálculo de deslocamento. O antigo businesses.address (texto livre) continua como resumo em uma linha.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->string('postal_code', 9)->nullable();
            $table->string('street')->nullable();
            $table->string('address_number', 20)->nullable();
            $table->string('complement', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 2)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['postal_code', 'street', 'address_number', 'complement', 'district', 'city', 'state', 'latitude', 'longitude']);
        });
    }
};
