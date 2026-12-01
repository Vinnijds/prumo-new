<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data e horário que o cliente sugeriu ao solicitar a visita. É só uma preferência:
 * não ocupa agenda, e a empresa confirma (ou escolhe outro horário) ao agendar a visita.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dateTime('preferred_starts_at')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn('preferred_starts_at');
        });
    }
};
