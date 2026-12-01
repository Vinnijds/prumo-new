<?php

namespace App\Models;

use App\Console\Commands\GeocodeLocations;
use App\Models\Concerns\BelongsToBusiness;
use App\Support\Address;
use Illuminate\Database\Eloquent\Model;

/**
 * Local de um serviço externo: cópia do endereço no momento da solicitação. Mudar o endereço
 * do cadastro do cliente depois não altera este registro (nem as visitas ligadas a ele).
 */
class ServiceLocation extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'postal_code', 'street', 'number', 'complement', 'district', 'city', 'state',
        'reference', 'latitude', 'longitude',
    ];

    protected function casts(): array
    {
        return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'geocode_tried_at' => 'datetime', 'geocode_not_found' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Endereço alterado sem posição nova: a antiga deixa de valer e a busca em segundo plano refaz
        static::saving(function (self $location) {
            if ($location->exists && $location->isDirty(['street', 'number', 'district', 'city', 'state', 'postal_code'])
                && !$location->isDirty(['latitude', 'longitude'])) {
                $location->forceFill(['latitude' => null, 'longitude' => null, 'geocode_tried_at' => null, 'geocode_not_found' => false]);
            }
        });
        // Endereço sem posição: avisa o agendador, que só consulta o banco quando há o que buscar
        static::saved(function (self $location) {
            if ($location->latitude === null && !$location->geocode_not_found) {
                GeocodeLocations::markPending();
            }
        });
    }

    public function getStreetLineAttribute(): string
    {
        return trim(implode(', ', array_filter([$this->street, $this->number, $this->complement])));
    }

    public function getCityLineAttribute(): string
    {
        return "{$this->district} · {$this->city}/{$this->state} · CEP {$this->postal_code}";
    }

    public function getOneLineAttribute(): string
    {
        return "{$this->street}, {$this->number} - {$this->district}, {$this->city} - {$this->state}, {$this->postal_code}";
    }

    /** Link para abrir o local no app de mapas (coordenadas, quando houver; senão o endereço). */
    public function getMapsUrlAttribute(): string
    {
        return $this->latitude && $this->longitude
            ? Address::mapsUrl("{$this->latitude},{$this->longitude}")
            : Address::mapsUrl($this->one_line);
    }
}
