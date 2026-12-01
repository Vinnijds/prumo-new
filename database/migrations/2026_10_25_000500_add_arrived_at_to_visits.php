<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quando o profissional chegou ao local. Visita iniciada sem chegada = "A caminho" para o cliente;
 * depois da chegada, "Em andamento". Não é um estado novo da visita (ela continua "em andamento").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->timestamp('arrived_at')->nullable()->after('started_at');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn('arrived_at');
        });
    }
};
