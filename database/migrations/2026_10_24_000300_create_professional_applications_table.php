<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pedido de cadastro feito pelo próprio profissional no site da empresa.
 * Não é uma conta: o usuário (com acesso) só é criado quando um admin da empresa aprova.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('professional_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 20)->nullable();
            $table->string('password'); // hash; vira a senha da conta se aprovado
            $table->text('message')->nullable(); // como o candidato se apresenta à empresa
            $table->string('status', 10)->default('pending'); // pending | approved | rejected
            $table->text('rejection_reason')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // conta criada na aprovação
            $table->timestamps();
            $table->unique(['business_id', 'email']);
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('professional_applications');
    }
};
