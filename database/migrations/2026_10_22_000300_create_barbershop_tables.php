<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Módulo de barbearia: expediente, disponibilidade dos barbeiros, agendamentos, atendimentos,
 * comissões e caixa. "Barbeiro" (barber_id) é um usuário com papel professional.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Expediente semanal da empresa (sem linha no dia = fechado)
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = domingo (Carbon)
            $table->string('schedule_name', 50)->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'day_of_week']);
        });

        // Horários cadastrados no Expediente, com ou sem dias marcados (ex: feriado pré-cadastrado)
        Schema::create('business_hour_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name', 50)->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->time('break_start')->nullable();
            $table->time('break_end')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Indisponibilidade semanal recorrente do barbeiro (ex: almoço)
        Schema::create('barber_weekly_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->index(['barber_id', 'day_of_week']);
        });

        // Bloqueios por data: do barbeiro (barber_id) ou da empresa toda (nulo). Sem horário = dia inteiro.
        Schema::create('blocked_times', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('reason', 100)->nullable();
            $table->timestamps();
            $table->index(['business_id', 'date']);
        });

        // Comissão específica de um barbeiro para um serviço (sobrepõe a comissão padrão dele)
        Schema::create('barber_service_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('commission_value', 10, 2);
            $table->timestamps();
            $table->unique(['barber_id', 'service_id']);
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('barber_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            // AGENDADO, CONFIRMADO, EM_ATENDIMENTO, CONCLUIDO, CANCELADO, NAO_COMPARECEU
            $table->string('status', 20)->default('AGENDADO');
            $table->string('payment_method', 40)->nullable();
            $table->text('observation')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 40)->nullable();
            $table->text('cancellation_message')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['business_id', 'date']);
            $table->index(['barber_id', 'date']);
            $table->index('customer_id');
        });

        // Atendimento realizado (gerado ao concluir um agendamento): base de faturamento e comissão
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('appointment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('barber_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->decimal('total_value', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('attendance_id')->constrained()->cascadeOnDelete();
            $table->foreignId('barber_id')->constrained('users')->restrictOnDelete();
            $table->decimal('amount', 10, 2);
            $table->enum('type', ['percentage', 'fixed']);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['barber_id', 'created_at']);
        });

        Schema::create('cash_registers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete(); // quem abriu
            $table->enum('status', ['open', 'closed'])->default('open');
            $table->timestamp('opened_at')->useCurrent();
            $table->timestamp('closed_at')->nullable();
            $table->decimal('initial_balance', 10, 2)->default(0);
            $table->decimal('expected_balance', 10, 2)->nullable();
            $table->decimal('actual_balance', 10, 2)->nullable();
            $table->decimal('difference', 10, 2)->nullable();
            $table->text('observation')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Um único caixa aberto por empresa (índice parcial: SQLite e PostgreSQL)
        DB::statement("create unique index cash_registers_one_open_per_business on cash_registers (business_id) where status = 'open' and deleted_at is null");

        Schema::create('cash_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cash_register_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['income', 'expense']);
            $table->decimal('amount', 10, 2);
            $table->string('description');
            $table->string('payment_method', 40)->nullable();
            $table->text('observation')->nullable();
            $table->date('date');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['business_id', 'date']);
        });
    }

    public function down(): void
    {
        foreach (['cash_movements', 'cash_registers', 'commissions', 'attendances', 'appointments',
            'barber_service_commissions', 'blocked_times', 'barber_weekly_blocks', 'business_hour_templates', 'business_hours'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
