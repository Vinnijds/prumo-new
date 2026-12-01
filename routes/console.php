<?php

use App\Console\Commands\GeocodeLocations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Fotos de serviços concluídos há mais de 5 dias são apagadas (online roda via schedule:work, docker/start.sh)
Schedule::command('photos:prune')->dailyAt('03:00')->withoutOverlapping();
// Posição no mapa dos endereços novos ou alterados: buscada em segundo plano, nunca durante o cálculo do profissional.
// Só roda com endereço pendente: consultar o banco a cada minuto deixa o Neon sempre acordado e esgota as horas grátis.
Schedule::command('locations:geocode')->everyMinute()
    ->when(fn () => GeocodeLocations::hasPending())->withoutOverlapping();
