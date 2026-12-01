<?php

namespace App\Models;

use App\Models\Concerns\BelongsToBusiness;
use App\Models\Service;
use App\Models\User;
use App\Enums\CustomerStatus;
use App\Enums\ServiceRequestStatus;
use App\Enums\VisitKind;
use App\Enums\VisitStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * Solicitação de serviço externo: intenção do cliente, sujeita à análise da empresa.
 * Não ocupa agenda; só as visitas ligadas a ela ocupam.
 */
class ServiceRequest extends Model
{
    use BelongsToBusiness;

    protected $fillable = [
        'customer_id', 'service_id', 'service_location_id', 'status', 'description', 'preferred_starts_at', 'preferred_from', 'preferred_until', 'contact_name',
        'contact_phone', 'rejection_reason', 'cancellation_reason',
        'decided_at', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ServiceRequestStatus::class,
            'preferred_starts_at' => 'datetime',
            'preferred_from' => 'date',
            'preferred_until' => 'date',
            'decided_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id')->withTrashed();
    }

    public function service()
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function location()
    {
        return $this->belongsTo(ServiceLocation::class, 'service_location_id');
    }

    public function visits()
    {
        return $this->hasMany(Visit::class)->orderBy('starts_at');
    }

    public function activeVisits()
    {
        return $this->hasMany(Visit::class)->whereIn('status', VisitStatus::ACTIVE)->orderBy('starts_at');
    }

    public function events()
    {
        return $this->hasMany(ServiceRequestEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /** Pedidos de atribuição dos profissionais. */
    public function interests()
    {
        return $this->hasMany(ServiceRequestInterest::class)->orderBy('created_at');
    }

    /** Pedidos de atribuição ainda aguardando o admin liberar. */
    public function pendingInterests()
    {
        return $this->interests()->where('status', ServiceRequestInterest::PENDING);
    }

    /** Sem profissional: pendente ou aceita, sem visita ativa e ainda não liberada (pode receber pedidos). */
    public function scopeOpen($query)
    {
        return $query->whereIn('status', [ServiceRequestStatus::Pending, ServiceRequestStatus::Accepted])
            ->whereDoesntHave('visits', fn ($q) => $q->whereIn('status', VisitStatus::ACTIVE))
            ->whereDoesntHave('interests', fn ($q) => $q->where('status', ServiceRequestInterest::ASSIGNED));
    }

    /** Profissional para quem o admin liberou a solicitação (ou null). */
    public function releasedTo(): ?int
    {
        return $this->interests()->where('status', ServiceRequestInterest::ASSIGNED)->value('professional_id');
    }

    /**
     * O profissional sinalizou que terminou (visita de execução concluída), mas o admin ainda não conferiu e
     * confirmou. Enquanto isso o cliente continua vendo o andamento anterior, nunca "Concluída".
     */
    public function awaitingConfirmation(): bool
    {
        return !$this->status->isClosed()
            && $this->visits->contains(fn ($visit) => $visit->status === VisitStatus::Completed && $visit->kind === VisitKind::Service)
            && !$this->visits->contains(fn ($visit) => $visit->status->isActive());
    }

    /**
     * Situação mostrada ao cliente (usa as visitas carregadas):
     *  - Solicitado: pendente ou aceita, sem visita ativa;
     *  - Agendado: visita marcada, ainda não iniciada;
     *  - A caminho: o profissional saiu para o local (visita iniciada) e ainda não avisou que chegou;
     *  - Em andamento: chegou ao local (ou o serviço começou em dia anterior), ou a conclusão foi sinalizada pelo
     *    profissional e ainda não confirmada pelo admin;
     *  - Concluído: só depois da confirmação do admin; Cancelado: cancelada ou recusada.
     */
    public function customerStatus(): CustomerStatus
    {
        if (in_array($this->status, [ServiceRequestStatus::Cancelled, ServiceRequestStatus::Rejected], true)) {
            return CustomerStatus::Cancelled;
        }
        if ($this->status === ServiceRequestStatus::Completed) {
            return CustomerStatus::Completed;
        }
        if ($this->awaitingConfirmation()) {
            return CustomerStatus::InProgress;
        }

        $running = $this->visits->first(fn ($visit) => $visit->status === VisitStatus::InProgress);
        if ($running) {
            $arrived = $running->arrived_at || ($running->started_at && !$running->started_at->isToday());

            return $arrived ? CustomerStatus::InProgress : CustomerStatus::OnTheWay;
        }

        return $this->visits->contains(fn ($visit) => $visit->status === VisitStatus::Scheduled) ? CustomerStatus::Scheduled : CustomerStatus::Requested;
    }

    /** Anotações internas da equipe (o cliente nunca vê), das mais antigas para as mais recentes. */
    public function internalNotes()
    {
        return $this->hasMany(ServiceRequestMessage::class)->where('visibility', ServiceRequestMessage::INTERNAL)->orderBy('created_at')->orderBy('id');
    }

    /** Atualizações publicadas para o cliente, das mais antigas para as mais recentes. */
    public function customerUpdates()
    {
        return $this->hasMany(ServiceRequestMessage::class)->where('visibility', ServiceRequestMessage::CUSTOMER)->orderBy('created_at')->orderBy('id');
    }

    /** Pode ser cancelada pelo cliente (ainda não concluída/encerrada e sem visita em andamento)? */
    public function cancellableByCustomer(): bool
    {
        return in_array($this->status, [ServiceRequestStatus::Pending, ServiceRequestStatus::Accepted, ServiceRequestStatus::Scheduled], true)
            && !$this->visits->contains(fn ($visit) => $visit->status === VisitStatus::InProgress);
    }

    /** Preferência de data do cliente, em texto (horário ou período), ou null. É só uma sugestão. */
    public function preferenceLabel(): ?string
    {
        if ($this->preferred_starts_at) {
            return $this->preferred_starts_at->translatedFormat('l, d/m/Y \à\s H:i');
        }
        if ($this->preferred_from) {
            return $this->preferred_from->equalTo($this->preferred_until)
                ? $this->preferred_from->translatedFormat('l, d/m/Y')
                : 'qualquer dia entre ' . $this->preferred_from->format('d/m') . ' e ' . $this->preferred_until->format('d/m/Y');
        }

        return null;
    }

    /** Próxima visita ativa (ou null). */
    public function nextVisit(): ?Visit
    {
        return $this->activeVisits()->first();
    }
}
