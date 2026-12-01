<?php

namespace App\Services\Routing;

/**
 * Provedor de rotas usado na estimativa de deslocamento. Para trocar de provedor, crie outra
 * implementação e mude o bind em AppServiceProvider (ver docs/ROTAS.md).
 *
 * Os métodos lançam RoutingUnavailable quando o serviço falha (fora do ar, cota esgotada, chave inválida)
 * e devolvem null quando o serviço responde, mas não acha o endereço ou o caminho.
 */
interface RoutingProvider
{
    /** Está pronto para uso (ex: chave configurada)? */
    public function configured(): bool;

    /** Coordenadas [latitude, longitude] de um endereço no Brasil, ou null se não achar. */
    public function geocode(string $address): ?array;

    /**
     * Distância de carro (só a ida) da partida até cada destino [latitude, longitude], numa chamada só.
     * Devolve os km na mesma ordem dos destinos; null onde não há caminho.
     *
     * @param  array<int, array{0: float, 1: float}>  $destinations
     * @return array<int, float|null>
     */
    public function drivingKmMany(float $fromLat, float $fromLng, array $destinations): array;

    /** Crédito exigido pelo provedor, mostrado junto dos resultados. */
    public function attribution(): string;
}
