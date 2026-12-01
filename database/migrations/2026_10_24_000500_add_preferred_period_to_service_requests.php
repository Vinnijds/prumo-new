<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Período que o cliente sugeriu ("qualquer dia entre"), quando a empresa permite (Configurações).
 * Como o horário preferido, é só uma sugestão: não reserva agenda.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->date('preferred_from')->nullable()->after('preferred_starts_at');
            $table->date('preferred_until')->nullable()->after('preferred_from');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['preferred_from', 'preferred_until']);
        });
    }
};
