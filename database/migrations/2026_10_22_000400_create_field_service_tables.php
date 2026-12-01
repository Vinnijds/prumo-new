<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo de serviços externos (ex: instalação de painéis solares).
 *
 * - service_requests: pedido do cliente, sujeito à análise da empresa. Não ocupa agenda.
 * - service_locations: endereço do serviço, cópia independente do cadastro do cliente.
 * - visits: compromisso com data, duração e instalador. Só a visita ocupa a agenda; uma solicitação
 *   pode ter várias (ex: vistoria seguida da instalação), cada uma com o próprio estado.
 * - service_request_events: histórico (aceite, recusa, agendamento, reagendamento, troca de instalador…).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Área de atendimento: um município ou o estado inteiro (city nulo, city_key vazio).
        // city_key = nome sem acentos e em minúsculas, para comparar o que o cliente digita.
        Schema::create('service_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('city', 100)->nullable();
            $table->string('city_key', 100)->default('');
            $table->char('state', 2);
            $table->timestamps();
            $table->unique(['business_id', 'state', 'city_key']);
        });

        Schema::create('service_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('postal_code', 9);
            $table->string('street');
            $table->string('number', 20);
            $table->string('complement', 100)->nullable();
            $table->string('district', 100);
            $table->string('city', 100);
            $table->char('state', 2);
            $table->string('reference')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->foreignId('service_location_id')->constrained()->restrictOnDelete();
            // pending, accepted, scheduled, completed, rejected, cancelled
            $table->string('status', 20)->default('pending');
            $table->text('description')->nullable();
            $table->string('contact_name', 100);
            $table->string('contact_phone', 20);
            $table->text('rejection_reason')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['business_id', 'status']);
            $table->index('customer_id');
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('professional_id')->constrained('users')->restrictOnDelete();
            $table->enum('kind', ['service', 'inspection'])->default('service');
            // Início e término no relógio; um serviço longo atravessa dias (noites e dias sem expediente
            // ficam dentro do intervalo, então o instalador fica ocupado com ele do início ao término)
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            // Horas de trabalho previstas (em minutos), contadas só dentro do expediente
            $table->unsignedInteger('work_minutes')->nullable();
            // Quando a duração foi escolhida em dias de trabalho (work_minutes = dias × jornada)
            $table->unsignedSmallInteger('work_days')->nullable();
            // scheduled, in_progress, completed, cancelled, no_show
            $table->string('status', 20)->default('scheduled');
            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
            $table->index(['professional_id', 'starts_at']);
            $table->index(['business_id', 'starts_at']);
        });

        Schema::create('service_request_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('visit_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 40);
            $table->json('details')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['service_request_id', 'created_at']);
        });

        // PostgreSQL: o banco recusa duas visitas ativas sobrepostas do mesmo instalador, mesmo com
        // requisições simultâneas. No SQLite as escritas já são serializadas e a aplicação usa trava + checagem.
        if (DB::getDriverName() === 'pgsql' && $this->hasBtreeGist()) {
            DB::statement('create extension if not exists btree_gist');
            DB::statement("alter table visits add constraint visits_no_overlap exclude using gist (
                professional_id with =,
                tsrange(starts_at, ends_at, '[)') with &&
            ) where (status in ('scheduled', 'in_progress'))");
        }
    }

    private function hasBtreeGist(): bool
    {
        return (bool) DB::selectOne("select 1 as ok from pg_available_extensions where name = 'btree_gist'");
    }

    public function down(): void
    {
        foreach (['service_request_events', 'visits', 'service_requests', 'service_locations', 'service_areas'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
