<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * O sistema passa a ser só de energia solar: saem as tabelas e colunas que existiam apenas para a barbearia
 * (agenda por horário, expediente com horas, caixa, comissões) e o tipo de negócio da empresa.
 *
 * Proteção dos dados: se o banco ainda tiver uma empresa do tipo barbearia, a migração para sem mudar nada.
 * No servidor isso impede a nova versão de subir (docker/start.sh usa "set -e") e a anterior continua no ar.
 * Antes de publicar, os dados da barbearia precisam ser exportados/separados (ver docs/DATABASE.md).
 *
 * Nada de energia solar é tocado: services (exceto duration_minutes, que a agenda por dias não usa desde
 * 2026_10_25_000600), service_*, visits, settings e users seguem como estão.
 */
return new class extends Migration
{
    /** Tabelas exclusivas da barbearia, na ordem segura para apagar (dependentes primeiro). */
    private const TABLES = [
        'cash_movements', 'cash_registers', 'commissions', 'attendances', 'appointments',
        'barber_service_commissions', 'blocked_times', 'barber_weekly_blocks',
        'business_hour_templates', 'business_hours',
    ];

    public function up(): void
    {
        if (Schema::hasColumn('businesses', 'type') && DB::table('businesses')->where('type', 'barbershop')->exists()) {
            throw new RuntimeException(
                'O banco ainda tem empresa do tipo barbearia (' . DB::table('businesses')->where('type', 'barbershop')->pluck('slug')->implode(', ') . '). '
                . 'Exporte/separe esses dados antes de publicar a versão só de energia solar (docs/DATABASE.md). Nada foi alterado.'
            );
        }

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['commission_type', 'commission_value']);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('duration_minutes');
        });

        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }

    /** Volta a estrutura (vazia); os dados de barbearia não existiam quando a migração rodou. */
    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->string('type', 20)->default('field_service');
        });
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedInteger('duration_minutes')->nullable();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('commission_type', 20)->default('percentage');
            $table->decimal('commission_value', 10, 2)->nullable();
        });

        (require __DIR__ . '/2026_10_22_000300_create_barbershop_tables.php')->up();
    }
};
