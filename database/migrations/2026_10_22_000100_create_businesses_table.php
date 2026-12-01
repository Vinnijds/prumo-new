<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Empresa atendida pela plataforma (barbearia, serviços externos…).
 *
 * Identidade (nome, endereço público, logotipo, contato) fica aqui; o tipo define o módulo operacional.
 * Regras operacionais de cada módulo ficam nas tabelas do próprio módulo ou em settings.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['barbershop', 'field_service'])->default('barbershop');
            $table->string('name', 100);
            $table->string('slug', 60)->unique();
            $table->string('logo_path')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('business_id')->references('id')->on('businesses')->nullOnDelete();
        });

        // Cada empresa tem os próprios clientes: o mesmo telefone/e-mail pode ser cliente de várias empresas,
        // com contas distintas. A equipe (admin e profissionais) entra pelo e-mail, que é único na plataforma.
        // Índices parciais (SQLite e PostgreSQL); contas excluídas não bloqueiam um novo cadastro.
        DB::statement("CREATE UNIQUE INDEX users_staff_email_unique ON users (email) WHERE role <> 'customer' AND deleted_at IS NULL");
        DB::statement("CREATE UNIQUE INDEX users_customer_email_unique ON users (business_id, email) WHERE role = 'customer' AND deleted_at IS NULL");
        DB::statement("CREATE UNIQUE INDEX users_customer_phone_unique ON users (business_id, phone) WHERE role = 'customer' AND phone IS NOT NULL AND deleted_at IS NULL");
    }

    public function down(): void
    {
        foreach (['users_staff_email_unique', 'users_customer_email_unique', 'users_customer_phone_unique'] as $index) {
            DB::statement("DROP INDEX IF EXISTS $index");
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
        });
        Schema::dropIfExists('businesses');
    }
};
