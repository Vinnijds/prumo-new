<?php

namespace App\Services\Routing;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Plano B para achar o endereço do cliente quando o provedor de rotas não está configurado ou não responde:
 * Nominatim (OpenStreetMap), grátis e sem chave. A política de uso pede no máximo 1 busca por segundo,
 * identificação do app e guardar o resultado; cada endereço é buscado uma vez e salvo no próprio local.
 */
class NominatimGeocoder
{
    public function geocode(string $address): ?array
    {
        try {
            $response = Http::withHeaders(['User-Agent' => config('app.name', 'Sistema solar') . ' (estimativa de deslocamento)'])
                ->acceptJson()
                ->timeout(config('services.routing.timeout', 8))
                ->get('https://nominatim.openstreetmap.org/search', ['q' => $address, 'format' => 'json', 'limit' => 1, 'countrycodes' => 'br']);
        } catch (ConnectionException $e) {
            throw new RoutingUnavailable('Nominatim fora do ar.', previous: $e);
        }

        if ($response->failed()) {
            throw new RoutingUnavailable("Nominatim respondeu {$response->status()}.");
        }

        $first = $response->json('0');

        return isset($first['lat'], $first['lon']) ? [(float) $first['lat'], (float) $first['lon']] : null;
    }

    /**
     * Endereço aproximado de um ponto (para pré-preencher o formulário do cliente, que confere e completa).
     * Campos no formato do formulário; null se o mapa não achar nada no Brasil.
     */
    public function reverse(float $lat, float $lng): ?array
    {
        try {
            $response = Http::withHeaders(['User-Agent' => config('app.name', 'Sistema solar') . ' (endereço do local do serviço)'])
                ->acceptJson()
                ->timeout(config('services.routing.timeout', 8))
                ->get('https://nominatim.openstreetmap.org/reverse', ['lat' => $lat, 'lon' => $lng, 'format' => 'json', 'addressdetails' => 1, 'zoom' => 18]);
        } catch (ConnectionException $e) {
            throw new RoutingUnavailable('Nominatim fora do ar.', previous: $e);
        }

        if ($response->failed()) {
            throw new RoutingUnavailable("Nominatim respondeu {$response->status()}.");
        }

        $address = $response->json('address');
        if (!is_array($address) || ($address['country_code'] ?? null) !== 'br') {
            return null;
        }

        $uf = str_starts_with((string) ($address['ISO3166-2-lvl4'] ?? ''), 'BR-') ? substr($address['ISO3166-2-lvl4'], 3) : null;

        return [
            'postal_code' => $address['postcode'] ?? null,
            'street' => $address['road'] ?? $address['pedestrian'] ?? null,
            'number' => $address['house_number'] ?? null,
            'district' => $address['suburb'] ?? $address['neighbourhood'] ?? $address['quarter'] ?? null,
            'city' => $address['city'] ?? $address['town'] ?? $address['village'] ?? $address['municipality'] ?? null,
            'state' => $uf,
        ];
    }
}
