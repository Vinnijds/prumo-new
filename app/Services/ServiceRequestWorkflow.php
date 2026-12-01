<?php

namespace App\Services;

use App\Models\Service;
use App\Models\User;
use App\Enums\ServiceRequestStatus;
use App\Enums\VisitStatus;
use App\Models\ServiceLocation;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestEvent;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Ciclo de vida da solicitação: envio pelo cliente, análise (aceite/recusa), cancelamento e conclusão.
 * Toda transição é validada aqui (no servidor) e registrada no histórico.
 */
class ServiceRequestWorkflow
{
    public function __construct(private ServiceAreaChecker $areas)
    {
    }

    /**
     * Cria a solicitação (pendente, sem agenda) com uma cópia do endereço informado.
     *
     * @throws DomainException fora da área de atendimento
     */
    public function submit(User $customer, Service $service, array $address, array $data): ServiceRequest
    {
        if (!$this->areas->covers($address['city'], $address['state'])) {
            throw new DomainException("Ainda não atendemos {$address['city']}/{$address['state']}.");
        }

        return DB::transaction(function () use ($customer, $service, $address, $data) {
            $location = ServiceLocation::create($address);

            $request = ServiceRequest::create([
                'customer_id' => $customer->id,
                'service_id' => $service->id,
                'service_location_id' => $location->id,
                'status' => ServiceRequestStatus::Pending,
                'description' => $data['description'] ?? null,
                'preferred_from' => $data['preferred_from'] ?? null,
                'preferred_until' => $data['preferred_until'] ?? null,
                'contact_name' => $data['contact_name'],
                'contact_phone' => $data['contact_phone'],
            ]);

            $this->record($request, 'requested', $customer);

            return $request;
        });
    }

    public function accept(ServiceRequest $request, User $actor): void
    {
        $this->transition($request, ServiceRequestStatus::Accepted, $actor, 'accepted', ['decided_at' => now()]);
    }

    public function reject(ServiceRequest $request, User $actor, string $reason): void
    {
        $this->transition($request, ServiceRequestStatus::Rejected, $actor, 'rejected', [
            'decided_at' => now(),
            'rejection_reason' => $reason,
        ], note: $reason);
    }

    /**
     * Cancela a solicitação (pela empresa ou pelo cliente) e as visitas ainda não iniciadas.
     */
    public function cancel(ServiceRequest $request, User $actor, string $reason): void
    {
        DB::transaction(function () use ($request, $actor, $reason) {
            $request = $this->lock($request);

            if ($request->activeVisits()->where('status', VisitStatus::InProgress)->exists()) {
                throw new DomainException('Há uma visita em andamento. Conclua ou cancele a visita antes.');
            }

            foreach ($request->activeVisits as $visit) {
                $visit->update(['status' => VisitStatus::Cancelled, 'cancellation_reason' => $reason]);
                $this->record($request, 'visit_cancelled', $actor, visitId: $visit->id, note: $reason);
            }

            $this->transition($request, ServiceRequestStatus::Cancelled, $actor, 'cancelled', [
                'cancellation_reason' => $reason,
            ], note: $reason, locked: true);
        });
    }

    /** Encerra como concluída (ex: após a vistoria, quando não haverá outra visita). */
    public function complete(ServiceRequest $request, User $actor): void
    {
        $this->transition($request, ServiceRequestStatus::Completed, $actor, 'completed');
    }

    /**
     * Aplica uma transição validada.
     *
     * @throws DomainException transição não permitida
     */
    public function transition(ServiceRequest $request, ServiceRequestStatus $to, ?User $actor, string $event, array $attributes = [], ?string $note = null, bool $locked = false, ?int $visitId = null): void
    {
        $apply = function () use ($request, $to, $actor, $event, $attributes, $note, $locked, $visitId) {
            $fresh = $locked ? $request : $this->lock($request);

            if (!$fresh->status->canTransitionTo($to)) {
                throw new DomainException("Não é possível passar de \"{$fresh->status->label()}\" para \"{$to->label()}\".");
            }

            if ($to->isClosed()) {
                $attributes['closed_at'] = now();
            }

            $from = $fresh->status->value;
            $fresh->update(['status' => $to] + $attributes);
            $request->setRawAttributes($fresh->getAttributes(), true);
            $this->record($fresh, $event, $actor, ['from' => $from, 'to' => $to->value], $note, $visitId);
        };

        $locked ? $apply() : DB::transaction($apply);
    }

    public function record(ServiceRequest $request, string $type, ?User $actor, ?array $details = null, ?string $note = null, ?int $visitId = null): void
    {
        ServiceRequestEvent::create([
            'service_request_id' => $request->id,
            'visit_id' => $visitId,
            'actor_id' => $actor?->id,
            'type' => $type,
            'details' => $details,
            'note' => $note,
        ]);
    }

    /** Relê a solicitação com trava de escrita (evita duas decisões simultâneas sobre a mesma solicitação). */
    private function lock(ServiceRequest $request): ServiceRequest
    {
        return ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
    }
}
