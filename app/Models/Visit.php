<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\User;
use App\Enums\VisitKind;
use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Visita: compromisso com início, término, horas de trabalho e instalador responsável. Um serviço longo
 * ocupa vários dias de expediente (ver WorkCalendar). Cada visita tem o próprio estado; reagendar ou trocar
 * o instalador altera a visita e fica registrado no histórico da solicitação.
 */
class Visit extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'service_request_id', 'professional_id', 'kind', 'starts_at', 'ends_at', 'work_days', 'shares_day', 'status', 'notes',
        'cancellation_reason', 'started_at', 'arrived_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => VisitKind::class,
            'status' => VisitStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'started_at' => 'datetime',
            'arrived_at' => 'datetime',
            'finished_at' => 'datetime',
            'shares_day' => 'boolean',
        ];
    }

    public function serviceRequest()
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function professional()
    {
        return $this->belongsTo(User::class, 'professional_id')->withTrashed();
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', VisitStatus::ACTIVE);
    }

    public function spansDays(): bool
    {
        return !$this->starts_at->isSameDay($this->ends_at);
    }

    /** Agenda por dias (sem horário): "qua, 05/11" ou, atravessando dias, "qua, 05/11 a qui, 06/11". */
    public function getPeriodLabelAttribute(): string
    {
        $day = fn ($at) => $at->translatedFormat('D, d/m');

        return $this->spansDays() ? $day($this->starts_at) . ' a ' . $day($this->ends_at) : $day($this->starts_at);
    }

    /** "menos de 1 dia", "1 dia", "5 dias" (0 = menos de 1 dia). */
    public static function durationLabel(int $days): string
    {
        return $days > 0 ? $days . ($days === 1 ? ' dia' : ' dias') : 'menos de 1 dia';
    }

    public function getDurationLabelAttribute(): string
    {
        return self::durationLabel($this->shares_day ? 0 : (int) $this->work_days);
    }
}
