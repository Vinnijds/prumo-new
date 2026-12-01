<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Histórico da solicitação: o que aconteceu, quando, por quem e com quais valores
 * (ex: reagendamento guarda o horário anterior e o novo).
 */
class ServiceRequestEvent extends Model
{
    use BelongsToBusiness;

    public const UPDATED_AT = null;

    protected $fillable = ['service_request_id', 'visit_id', 'actor_id', 'type', 'details', 'note'];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    /** Descrição de cada tipo de evento, para a linha do tempo. */
    public const LABELS = [
        'requested' => 'Solicitação enviada',
        'accepted' => 'Solicitação aceita',
        'rejected' => 'Solicitação recusada',
        'cancelled' => 'Solicitação cancelada',
        'completed' => 'Solicitação concluída',
        'visit_scheduled' => 'Visita agendada',
        'visit_rescheduled' => 'Visita reagendada',
        'visit_reassigned' => 'Instalador alterado',
        'visit_started' => 'Profissional a caminho',
        'visit_arrived' => 'Profissional chegou ao local',
        'visit_completed' => 'Visita concluída',
        'visit_cancelled' => 'Visita cancelada',
        'visit_no_show' => 'Cliente ausente na visita',
        'awaiting_schedule' => 'Aguardando nova visita',
        'visit_forecast_changed' => 'Previsão de conclusão alterada',
        'released' => 'Liberada para um profissional',
        'release_revoked' => 'Liberação retirada',
    ];

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id')->withTrashed();
    }

    public function visit()
    {
        return $this->belongsTo(Visit::class);
    }

    public function getLabelAttribute(): string
    {
        return self::LABELS[$this->type] ?? $this->type;
    }
}
