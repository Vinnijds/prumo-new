<?php

namespace App\Services\Routing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * openrouteservice (HeiGIT), plano gratuito com chave: geocodificação e rotas de carro sobre o OpenStreetMap.
 * A chave (ORS_API_KEY) fica só no servidor e vai no cabeçalho Authorization, nunca na página.
 */
class OpenRouteService implements RoutingProvider
{
    private const BASE = 'https://api.openrouteservice.org';

    public function configured(): bool
    {
        return filled(config('services.routing.openrouteservice_key'));
    }

    public function geocode(string $address): ?array
    {
        $json = $this->send('get', '/geocode/search', ['text' => $address, 'boundary.country' => 'BR', 'size' => 1])->json();
        $coordinates = $json['features'][0]['geometry']['coordinates'] ?? null; // [longitude, latitude]

        return is_array($coordinates) && count($coordinates) === 2 ? [(float) $coordinates[1], (float) $coordinates[0]] : null;
    }

    public function drivingKmMany(float $fromLat, float $fromLng, array $destinations): array
    {
        if ($destinations === []) {
            return [];
        }

        // Matrix: uma chamada para todos os destinos (conta 1 na cota, não 1 por cartão). Coordenadas em [lng, lat].
        $locations = [[$fromLng, $fromLat], ...array_map(fn ($point) => [$point[1], $point[0]], array_values($destinations))];
        $row = $this->send('post', '/v2/matrix/driving-car', [
            'locations' => $locations,
            'sources' => [0],
            'destinations' => range(1, count($destinations)),
            'metrics' => ['distance'],
            'units' => 'km',
        ])->json('distances.0');
        // Resposta fora do formato esperado é falha do serviço (linha reta), não "sem caminho" (que fica em cache)
        if (!is_array($row) || count($row) !== count($destinations)) {
            throw new RoutingUnavailable('Provedor de rotas respondeu sem as distâncias.');
        }

        return array_map(fn ($index) => is_numeric($row[$index] ?? null) ? round((float) $row[$index], 1) : null, array_keys(array_values($destinations)));
    }

    public function attribution(): string
    {
        return 'Rotas: openrouteservice.org (HeiGIT) · Mapas: © colaboradores do OpenStreetMap';
    }

    private function send(string $method, string $path, array $data): Response
    {
        if (!$this->configured()) {
            throw new RoutingUnavailable('Provedor de rotas não configurado (ORS_API_KEY).');
        }

        try {
            $response = Http::withHeaders(['Authorization' => config('services.routing.openrouteservice_key')])
                ->acceptJson()
                ->timeout(config('services.routing.timeout', 8))
                ->{$method}(self::BASE . $path, $data);
        } catch (ConnectionException $e) {
            throw new RoutingUnavailable('Provedor de rotas fora do ar.', previous: $e);
        }

        if ($response->failed()) {
            throw new RoutingUnavailable("Provedor de rotas respondeu {$response->status()}.");
        }

        return $response;
    }
}
