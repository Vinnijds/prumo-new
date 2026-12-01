<?php

namespace App\Services;

use App\Models\ServiceLocation;
use App\Services\Routing\NominatimGeocoder;
use App\Services\Routing\RoutingProvider;
use App\Services\Routing\RoutingUnavailable;

/**
 * Acha e guarda a posição (latitude/longitude) do endereço de um serviço. Usa o provedor de rotas,
 * se configurado, e o Nominatim (OpenStreetMap) como plano B. Chamado só em segundo plano
 * (locations:geocode), nunca durante o cálculo do profissional.
 */
class LocationGeocoder
{
    public function __construct(private RoutingProvider $routing, private NominatimGeocoder $nominatim)
    {
    }

    /** true = achou e guardou; false = o mapa respondeu que não achou; null = nenhum serviço respondeu (tentar depois). */
    public function locate(ServiceLocation $location): ?bool
    {
        $address = "{$location->street}, {$location->number}, {$location->district}, {$location->city}, {$location->state}, Brasil";
        $found = null;
        $answered = false;
        $searches = [
            fn () => $this->routing->configured() ? $this->routing->geocode($address) : throw new RoutingUnavailable('sem provedor'),
            fn () => $this->nominatim->geocode($address),
        ];
        foreach ($searches as $search) {
            try {
                $found = $search();
                $answered = true;
                if ($found) {
                    break;
                }
            } catch (RoutingUnavailable) {
                // tenta o próximo
            }
        }

        $location->forceFill([
            'latitude' => $found[0] ?? null,
            'longitude' => $found[1] ?? null,
            'geocode_tried_at' => now(),
            'geocode_not_found' => $answered && !$found,
        ])->save();

        return $found ? true : ($answered ? false : null);
    }
}
