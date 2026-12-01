<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedido de atribuição: o profissional pede para ficar com uma solicitação ainda sem profissional.
 * Não atribui nada; o admin decide ao agendar a visita (o escolhido vira "assigned", os outros "declined").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_request_interests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 10)->default('pending'); // pending | assigned | declined
            $table->timestamps();
            $table->unique(['service_request_id', 'professional_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_interests');
    }
};
