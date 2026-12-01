<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indicação de profissionais: cada admin/profissional ativo pode ter um código (gerar outro troca o anterior;
 * apagar revoga). O pedido de cadastro guarda quem indicou, só para a lista do admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('referral_code', 12)->nullable()->unique();
        });
        Schema::table('professional_applications', function (Blueprint $table) {
            $table->foreignId('referred_by')->nullable()->after('message')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('professional_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['referral_code']);
            $table->dropColumn('referral_code');
        });
    }
};
