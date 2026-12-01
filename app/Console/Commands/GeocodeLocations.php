<?php

namespace App\Console\Commands;

use App\Models\ServiceLocation;
use App\Services\LocationGeocoder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;

/**
 * Preenche a posição dos endereços de serviço que ainda não têm (novos, alterados ou antigos), todas as empresas.
 * O agendador (routes/console.php) só a roda quando há endereço marcado como pendente: consultar o banco a cada
 * minuto impedia o Neon de adormecer e esgotou as horas grátis. Uma busca por segundo: regra de uso do Nominatim.
 * Se nenhum serviço de mapas responder, tenta de novo depois de RETRY_MINUTES.
 */
class GeocodeLocations extends Command
{
    private const RETRY_MINUTES = 30;

    /** Aviso de "há endereço sem posição", guardado no cache em arquivo (não toca no banco). */
    public const PENDING_KEY = 'locations:geocode-pending';

    public static function markPending(): void
    {
        Cache::forever(self::PENDING_KEY, true);
    }

    public static function hasPending(): bool
    {
        return Cache::has(self::PENDING_KEY);
    }

    protected $signature = 'locations:geocode {--limit=40 : Máximo de endereços por execução}';

    protected $description = 'Busca e guarda a posição no mapa dos endereços de serviço sem coordenadas';

    public function handle(LocationGeocoder $geocoder): int
    {
        $pending = ServiceLocation::withoutGlobalScopes()
            ->whereNull('latitude')
            ->where('geocode_not_found', false)
            ->where(fn ($query) => $query->whereNull('geocode_tried_at')->orWhere('geocode_tried_at', '<=', now()->subMinutes(self::RETRY_MINUTES)))
            ->orderBy('id')
            ->limit((int) $this->option('limit'))
            ->get();

        $found = 0;
        foreach ($pending as $index => $location) {
            if ($index > 0) {
                Sleep::for(1)->second();
            }
            if ($geocoder->locate($location)) {
                $found++;
            }
        }

        // Nada mais à espera (nem de nova tentativa): o agendador para de consultar o banco
        $waiting = ServiceLocation::withoutGlobalScopes()->whereNull('latitude')->where('geocode_not_found', false)->exists();
        $waiting ? self::markPending() : Cache::forget(self::PENDING_KEY);

        $this->info("Endereços localizados: {$found} de {$pending->count()}");

        return self::SUCCESS;
    }
}
