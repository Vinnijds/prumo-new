<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agenda por dias: serviços de menos de um dia (shares_day) podem dividir a data com outros serviços do mesmo
 * instalador (a tela avisa do possível conflito). Serviços de um dia ou mais continuam sem sobreposição:
 * no PostgreSQL a restrição visits_no_overlap passa a valer só entre eles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->boolean('shares_day')->default(false)->after('work_days');
        });

        $this->recreateConstraint("status in ('scheduled', 'in_progress') and not shares_day");
    }

    public function down(): void
    {
        $this->recreateConstraint("status in ('scheduled', 'in_progress')");

        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn('shares_day');
        });
    }

    private function recreateConstraint(string $where): void
    {
        if (DB::getDriverName() !== 'pgsql' || !DB::selectOne("select 1 as ok from pg_available_extensions where name = 'btree_gist'")) {
            return;
        }

        DB::statement('create extension if not exists btree_gist');
        DB::statement('alter table visits drop constraint if exists visits_no_overlap');
        DB::statement("alter table visits add constraint visits_no_overlap exclude using gist (
            professional_id with =,
            tsrange(starts_at, ends_at, '[)') with &&
        ) where ({$where})");
    }
};
