<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Usuários de todas as empresas.
 *
 * role: admin (gestor da empresa), professional (barbeiro, instalador…: o rótulo vem do tipo da empresa)
 * ou customer. business_id é a empresa onde admin/profissional trabalha; para o cliente, a empresa
 * onde se cadastrou (a conta do cliente é única e pode ser usada em outras empresas).
 * A chave estrangeira de business_id é criada junto com a tabela businesses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->nullable()->index();
            $table->string('name');
            // Único por empresa no caso de clientes; global para a equipe (índices em create_businesses_table)
            $table->string('email');
            $table->timestamp('email_verified_at')->nullable();
            // Cliente: guarda o hash do PIN de acesso (criado por ele no 1º login); equipe: a senha
            $table->string('password');
            // Quando o cliente criou o PIN (nulo = ainda não criou: o próximo acesso pede para criar)
            $table->timestamp('pin_set_at')->nullable();
            $table->enum('role', ['admin', 'professional', 'customer'])->default('customer');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->string('phone', 20)->nullable()->index();
            $table->string('avatar')->nullable();
            $table->string('job_title', 100)->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('birthday')->nullable();

            // Endereço cadastral (o endereço de cada atendimento externo é uma cópia própria)
            $table->string('postal_code', 9)->nullable();
            $table->string('street')->nullable();
            $table->string('address_number', 20)->nullable();
            $table->string('complement', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->char('state', 2)->nullable();

            // Comissão padrão do profissional (módulo de barbearia); vazio = regra padrão do sistema
            $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('commission_value', 10, 2)->nullable();

            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};
