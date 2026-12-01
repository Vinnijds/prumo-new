<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mensagens de uma solicitação de serviço externo, só acrescentadas (nunca editadas nem apagadas):
 * - internal: anotações entre profissionais e a empresa (dúvidas, riscos, sugestão de valor…). O cliente nunca vê.
 * - customer: atualizações publicadas para o cliente acompanhar o serviço pelo app.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_request_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('visibility', 10); // internal | customer
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['service_request_id', 'visibility', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_request_messages');
    }
};
