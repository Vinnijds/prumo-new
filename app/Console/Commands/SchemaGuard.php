<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Trava de segurança antes do "migrate" na inicialização do servidor (docker/start.sh).
 *
 * O esquema foi consolidado (barbershops → businesses e outras mudanças). Rodar as migrações novas sobre
 * um banco ainda no esquema antigo falharia no meio do caminho e deixaria o banco pela metade. Com o banco
 * antigo, este comando falha: o servidor novo não sobe e a hospedagem mantém a versão anterior no ar.
 * O caminho certo é um banco novo, criado do zero com "migrate" (ver docs/PUBLICACAO.md).
 */
class SchemaGuard extends Command
{
    protected $signature = 'schema:guard';

    protected $description = 'Recusa migrar um banco que ainda está no esquema antigo (antes da plataforma modular)';

    public function handle(): int
    {
        if (Schema::hasTable('barbershops') && !Schema::hasTable('businesses')) {
            $this->error('Banco no esquema antigo (tabela "barbershops"). Não é possível migrar por cima.');
            $this->line('Aponte DB_URL para um banco novo e rode o migrate nele (ver docs/PUBLICACAO.md).');

            return self::FAILURE;
        }

        $this->info('Esquema compatível.');

        return self::SUCCESS;
    }
}
