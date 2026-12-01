<?php

namespace App\Services;

use App\Models\ServiceArea;
use App\Support\Address;

/**
 * Regra de área de atendimento da empresa atual:
 *  - sem nenhuma área cadastrada, a empresa atende em qualquer lugar (empresa nova funciona sem configurar);
 *  - com áreas cadastradas, o cliente só consegue enviar solicitação para um município cadastrado
 *    ou para qualquer município de um estado cadastrado inteiro.
 */
class ServiceAreaChecker
{
    public function restricts(): bool
    {
        return ServiceArea::exists();
    }

    public function covers(string $city, string $state): bool
    {
        if (!$this->restricts()) {
            return true;
        }

        return ServiceArea::where('state', strtoupper($state))
            ->whereIn('city_key', ['', Address::cityKey($city)])
            ->exists();
    }

    /** Lista para exibir ao cliente ("Atendemos: RJ (todo o estado), Osasco/SP"). Municípios de um estado inteiro não se repetem. */
    public function summary(): string
    {
        $areas = ServiceArea::orderBy('state')->orderBy('city_key')->get();
        $wholeStates = $areas->filter->isWholeState()->pluck('state')->all();

        return $areas->reject(fn ($area) => !$area->isWholeState() && in_array($area->state, $wholeStates, true))
            ->map->label
            ->implode(', ');
    }
}
