<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Support\Address;
use Illuminate\Database\Eloquent\Model;

/**
 * Área atendida pela empresa: um município ou um estado inteiro (city nulo).
 * Sem nenhuma cadastrada, a empresa atende qualquer lugar.
 */
class ServiceArea extends Model
{
    use BelongsToBusiness;

    protected $fillable = ['city', 'city_key', 'state'];

    protected static function booted(): void
    {
        static::saving(function (ServiceArea $area) {
            $area->city = trim((string) $area->city) ?: null;
            $area->state = strtoupper($area->state);
            $area->city_key = $area->city ? Address::cityKey($area->city) : '';
        });
    }

    public function isWholeState(): bool
    {
        return $this->city === null;
    }

    /** "Campinas/SP" ou "SP (todo o estado)". */
    public function getLabelAttribute(): string
    {
        return $this->isWholeState() ? "{$this->state} (todo o estado)" : "{$this->city}/{$this->state}";
    }
}
