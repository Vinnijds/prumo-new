<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Serviço oferecido pela empresa (ex: instalação de painéis, manutenção, vistoria). A duração é em dias de
 * trabalho (duration_days; vazio = menos de 1 dia), usada pela agenda de visitas (WorkCalendar).
 */
class Service extends Model
{
    use BelongsToBusiness, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'description', 'price', 'duration_days', 'icon', 'active'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'active' => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
