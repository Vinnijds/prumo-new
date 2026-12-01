<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabelas compartilhadas por todos os módulos: configurações por empresa, catálogo de serviços,
 * arquivos enviados (quando o disco do servidor não é permanente) e códigos de verificação do login.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Regras operacionais simples por empresa (ex: limite de antecedência). Ausente = valor padrão do código.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('key', 60);
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string');
            $table->timestamps();
            $table->unique(['business_id', 'key']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->unsignedInteger('duration_minutes');
            // Serviços externos: duração em dias de trabalho (convertida em horas pela jornada do expediente).
            // Preenchida, vale no lugar de duration_minutes.
            $table->unsignedSmallInteger('duration_days')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['business_id', 'active']);
        });

        Schema::create('stored_files', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->longText('contents'); // base64
            $table->timestamps();
        });

        Schema::create('verification_codes', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 20)->index();
            $table->string('code');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_codes');
        Schema::dropIfExists('stored_files');
        Schema::dropIfExists('services');
        Schema::dropIfExists('settings');
    }
};
