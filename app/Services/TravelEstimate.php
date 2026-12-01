<?php

namespace App\Services;

/**
 * Estimativa de deslocamento: litros = distância ÷ consumo (km/L); custo = litros × preço do litro.
 * Ida e volta = trecho de ida + trecho de volta, cada um calculado à parte (as ruas podem ser outras na volta).
 */
class TravelEstimate
{
    /** Distância em linha reta (fórmula de Haversine), em km: o plano B quando não há rota pelas ruas. */
    public static function straightLineKm(float $fromLat, float $fromLng, float $toLat, float $toLng): float
    {
        $rad = M_PI / 180;
        $a = sin(($toLat - $fromLat) * $rad / 2) ** 2
            + cos($fromLat * $rad) * cos($toLat * $rad) * sin(($toLng - $fromLng) * $rad / 2) ** 2;

        return round(6371 * 2 * asin(min(1, sqrt($a))), 1);
    }

    /**
     * @return array{km: float, liters: ?float, cost: ?float}
     *         liters e cost ficam nulos sem consumo ou preço válidos (maiores que zero).
     */
    public static function calculate(float $km, ?float $kmPerLiter, ?float $pricePerLiter): array
    {
        $km = round($km, 1);
        $liters = $kmPerLiter > 0 ? $km / $kmPerLiter : null;
        $cost = $liters !== null && $pricePerLiter > 0 ? $liters * $pricePerLiter : null;

        return [
            'km' => $km,
            'liters' => $liters === null ? null : round($liters, 2),
            'cost' => $cost === null ? null : round($cost, 2),
        ];
    }
}
