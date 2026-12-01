<?php

namespace App\Services;

use App\Models\User;
use App\Enums\ServiceRequestStatus;
use App\Enums\VisitKind;
use App\Enums\VisitStatus;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestInterest;
use App\Models\Visit;
use App\Support\Company;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Agenda das visitas: agendar, reagendar, trocar o instalador, cancelar e registrar a execução.
 *
 * Agenda só com dias: a visita ocupa datas inteiras, do dia de início ao último dia de trabalho do serviço
 * (WorkCalendar). Um serviço longo ocupa o instalador por vários dias.
 *
 * Serviço de menos de um dia (shares_day) pode dividir a data com outros do mesmo instalador: a operação
 * segue e $warning traz o aviso de possível conflito. Dois serviços de um dia ou mais não se sobrepõem,
 * o que é impedido em três camadas:
 *  1. trava por empresa (as alterações de agenda de uma empresa não se intercalam);
 *  2. checagem dentro da transação, já com a trava;
 *  3. no PostgreSQL, restrição de exclusão no banco (visits_no_overlap), que vale mesmo fora da aplicação.
 */
class VisitScheduler
{
    /** Segundos que uma requisição espera pela trava da agenda antes de desistir. */
    public static int $lockWaitSeconds = 10;

    /** Aviso da última operação (serviço dividindo a data com outro), para a tela mostrar. Não bloqueia. */
    public ?string $warning = null;

    public function __construct(private ServiceRequestWorkflow $workflow, private WorkCalendar $calendar)
    {
    }

    /**
     * Libera a solicitação para um dos profissionais que pediram (aceitando-a, se ainda pendente).
     * Os outros pedidos ficam recusados. Quem marca o dia da visita é o profissional liberado.
     */
    public function release(ServiceRequest $request, ServiceRequestInterest $interest, User $actor): void
    {
        DB::transaction(function () use ($request, $interest, $actor) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $interest = ServiceRequestInterest::whereKey($interest->id)->lockForUpdate()->firstOrFail();

            if ($interest->service_request_id !== $request->id || $interest->status !== ServiceRequestInterest::PENDING) {
                throw new DomainException('Este pedido não está mais aguardando liberação.');
            }
            if ($request->status->isClosed() || $request->activeVisits()->exists() || $request->releasedTo()) {
                throw new DomainException('A solicitação já está com um profissional. Retire a liberação antes.');
            }
            $this->assertAssignable($interest->professional()->firstOrFail());

            if ($request->status === ServiceRequestStatus::Pending) {
                $this->workflow->transition($request, ServiceRequestStatus::Accepted, $actor, 'accepted', locked: true);
            }
            $interest->update(['status' => ServiceRequestInterest::ASSIGNED]);
            ServiceRequestInterest::where('service_request_id', $request->id)->whereKeyNot($interest->id)
                ->where('status', ServiceRequestInterest::PENDING)->update(['status' => ServiceRequestInterest::DECLINED]);
            $this->workflow->record($request, 'released', $actor, ['professional_id' => $interest->professional_id]);
        });
    }

    /** Retira a liberação (sem visita ativa): os outros pedidos voltam a aguardar e o admin pode liberar de novo. */
    public function revokeRelease(ServiceRequest $request, User $actor): void
    {
        DB::transaction(function () use ($request, $actor) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($request->activeVisits()->exists()) {
                throw new DomainException('Cancele a visita marcada antes de retirar a liberação.');
            }
            $released = ServiceRequestInterest::where('service_request_id', $request->id)->where('status', ServiceRequestInterest::ASSIGNED)->first();
            if (!$released) {
                throw new DomainException('A solicitação não está liberada para ninguém.');
            }

            ServiceRequestInterest::where('service_request_id', $request->id)->where('status', ServiceRequestInterest::DECLINED)
                ->update(['status' => ServiceRequestInterest::PENDING]);
            $released->update(['status' => ServiceRequestInterest::DECLINED]);
            $this->workflow->record($request, 'release_revoked', $actor, ['professional_id' => $released->professional_id]);
        });
    }

    /**
     * Agenda uma visita começando no dia $day, com $serviceDays dias de trabalho (0 = menos de 1 dia).
     * Só o profissional para quem a solicitação foi liberada.
     */
    public function schedule(ServiceRequest $request, User $professional, CarbonImmutable $day, int $serviceDays, VisitKind $kind, ?string $notes, User $actor): Visit
    {
        $this->assertAssignable($professional);
        [$startsAt, $endsAt] = $this->period($day, $serviceDays);
        $short = $serviceDays === 0;

        return $this->withAgendaLock(function () use ($request, $professional, $startsAt, $endsAt, $serviceDays, $kind, $notes, $actor, $short) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (!$request->status->canSchedule()) {
                throw new DomainException("Solicitação \"{$request->status->label()}\" não pode receber visita.");
            }
            $this->assertSingleProfessional($request, $professional->id);
            if ($request->releasedTo() !== $professional->id) {
                throw new DomainException('Esta solicitação não foi liberada para você.');
            }

            $this->warning = $this->assertFree($professional->id, $startsAt, $endsAt, $short);

            $visit = Visit::create([
                'service_request_id' => $request->id,
                'professional_id' => $professional->id,
                'kind' => $kind,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'work_days' => max(1, $serviceDays),
                'shares_day' => $short,
                'status' => VisitStatus::Scheduled,
                'notes' => $notes,
            ]);

            if ($request->status === ServiceRequestStatus::Accepted) {
                $this->workflow->transition($request, ServiceRequestStatus::Scheduled, $actor, 'visit_scheduled', locked: true, visitId: $visit->id);
            } else {
                $this->workflow->record($request, 'visit_scheduled', $actor, visitId: $visit->id);
            }

            return $visit;
        });
    }

    /** Novo dia de início (mesma duração): libera o período anterior e reserva o novo na mesma transação. */
    public function reschedule(Visit $visit, CarbonImmutable $day, User $actor): Visit
    {
        return $this->withAgendaLock(function () use ($visit, $day, $actor) {
            $visit = $this->lockVisit($visit);
            $this->assertStatus($visit, VisitStatus::Scheduled, 'Só visitas agendadas (não iniciadas) podem mudar de dia.');

            [$startsAt, $endsAt] = $this->period($day, $visit->shares_day ? 0 : (int) $visit->work_days);
            $this->warning = $this->assertFree($visit->professional_id, $startsAt, $endsAt, $visit->shares_day, $visit->id);

            $before = ['starts_at' => $visit->starts_at->toDateTimeString(), 'ends_at' => $visit->ends_at->toDateTimeString()];
            $visit->update(['starts_at' => $startsAt, 'ends_at' => $endsAt]);

            $this->workflow->record($visit->serviceRequest, 'visit_rescheduled', $actor, [
                'from' => $before,
                'to' => ['starts_at' => $startsAt->toDateTimeString(), 'ends_at' => $endsAt->toDateTimeString()],
            ], visitId: $visit->id);

            return $visit;
        });
    }

    /**
     * O instalador muda a previsão de conclusão do próprio serviço: o último dia passa a ser o escolhido.
     * Vale na hora para a agenda (sem aprovação); os dias de trabalho são recontados.
     */
    public function updateForecast(Visit $visit, CarbonImmutable $endDay, User $actor): Visit
    {
        if (!$this->calendar->isWorkday($endDay)) {
            throw new DomainException('Esse dia é folga. Escolha um dia de trabalho.');
        }
        $endsAt = $endDay->endOfDay();

        return $this->withAgendaLock(function () use ($visit, $endsAt, $actor) {
            $visit = $this->lockVisit($visit);
            if (!$visit->status->isActive()) {
                throw new DomainException('Só serviços agendados ou em andamento podem mudar a previsão.');
            }
            $startsAt = CarbonImmutable::parse($visit->starts_at);
            if ($endsAt->lt($startsAt)) {
                throw new DomainException('A previsão de conclusão não pode ser antes do início do serviço.');
            }

            // Passou de um dia: deixa de ser "menos de 1 dia"
            $short = $visit->shares_day && $endsAt->isSameDay($startsAt);
            $this->warning = $this->assertFree($visit->professional_id, $startsAt, $endsAt, $short, $visit->id);

            $before = $visit->ends_at->toDateTimeString();
            $visit->update(['ends_at' => $endsAt, 'work_days' => $this->calendar->workDaysBetween($startsAt, $endsAt), 'shares_day' => $short]);
            $this->workflow->record($visit->serviceRequest, 'visit_forecast_changed', $actor, [
                'from' => $before, 'to' => $endsAt->toDateTimeString(),
            ], visitId: $visit->id);

            return $visit;
        });
    }

    public function cancel(Visit $visit, string $reason, User $actor): Visit
    {
        return $this->finishWith($visit, VisitStatus::Cancelled, $actor, 'visit_cancelled', ['cancellation_reason' => $reason], $reason);
    }

    public function start(Visit $visit, User $actor): Visit
    {
        return $this->finishWith($visit, VisitStatus::InProgress, $actor, 'visit_started', ['started_at' => now()]);
    }

    /** O profissional avisa que chegou ao local: para o cliente, de "A caminho" para "Em andamento". */
    public function arrive(Visit $visit, User $actor): Visit
    {
        return DB::transaction(function () use ($visit, $actor) {
            $visit = $this->lockVisit($visit);
            if ($visit->status !== VisitStatus::InProgress || $visit->arrived_at) {
                throw new DomainException('Avise a chegada depois de sair para a visita (e só uma vez).');
            }
            $visit->update(['arrived_at' => now()]);
            $this->workflow->record($visit->serviceRequest, 'visit_arrived', $actor, visitId: $visit->id);

            return $visit;
        });
    }

    public function complete(Visit $visit, User $actor, ?string $notes = null): Visit
    {
        return $this->finishWith($visit, VisitStatus::Completed, $actor, 'visit_completed', [
            'finished_at' => now(),
        ] + ($notes ? ['notes' => $notes] : []), $notes);
    }

    public function noShow(Visit $visit, User $actor, ?string $notes = null): Visit
    {
        return $this->finishWith($visit, VisitStatus::NoShow, $actor, 'visit_no_show', ['finished_at' => now()], $notes);
    }

    /**
     * Muda o estado da visita e acerta a solicitação:
     *  - visita de execução concluída: é só a conclusão sinalizada; a solicitação fica como estava até o admin
     *    conferir fotos e anotações e confirmar (ServiceRequestWorkflow::complete);
     *  - vistoria concluída, visita cancelada ou cliente ausente, sem outra visita ativa: volta para "a agendar".
     */
    private function finishWith(Visit $visit, VisitStatus $to, User $actor, string $event, array $attributes, ?string $note = null): Visit
    {
        return DB::transaction(function () use ($visit, $to, $actor, $event, $attributes, $note) {
            $visit = $this->lockVisit($visit);

            if (!$visit->status->canTransitionTo($to)) {
                throw new DomainException("Visita \"{$visit->status->label()}\" não pode passar para \"{$to->label()}\".");
            }

            $visit->update(['status' => $to] + $attributes);
            $request = ServiceRequest::whereKey($visit->service_request_id)->lockForUpdate()->firstOrFail();
            $this->workflow->record($request, $event, $actor, visitId: $visit->id, note: $note);

            if ($to === VisitStatus::InProgress || $request->status !== ServiceRequestStatus::Scheduled) {
                return $visit;
            }

            if ($to === VisitStatus::Completed && $visit->kind === VisitKind::Service) {
                return $visit; // aguardando a conferência do admin
            }
            if (!$request->activeVisits()->exists()) {
                $this->workflow->transition($request, ServiceRequestStatus::Accepted, $actor, 'awaiting_schedule', locked: true, visitId: $visit->id);
            }

            return $visit;
        });
    }

    /** O instalador existe, está ativo e trabalha na empresa atual. */
    private function assertAssignable(User $professional): void
    {
        if (!$professional->isProfessional() || $professional->status !== 'active' || !$professional->worksAt(Company::id())) {
            throw new DomainException('Instalador indisponível nesta empresa.');
        }
    }

    /** Período em datas inteiras: do dia de início (hoje ou depois, dia de trabalho) ao último dia de trabalho. */
    private function period(CarbonImmutable $day, int $serviceDays): array
    {
        if ($day->startOfDay()->lt(CarbonImmutable::today())) {
            throw new DomainException('Escolha hoje ou um dia futuro.');
        }
        if (!$this->calendar->isWorkday($day)) {
            throw new DomainException('Esse dia é folga. Escolha um dia de trabalho.');
        }

        return [$day->startOfDay(), $this->calendar->lastDay($day, $serviceDays)->endOfDay()];
    }

    /** Uma solicitação não fica com visitas ativas de instaladores diferentes ao mesmo tempo. */
    private function assertSingleProfessional(ServiceRequest $request, int $professionalId, ?int $ignoreVisitId = null): void
    {
        $other = $request->visits()->active()->where('professional_id', '!=', $professionalId)
            ->when($ignoreVisitId, fn ($q) => $q->whereKeyNot($ignoreVisitId))->with('professional')->first();

        if ($other) {
            throw new DomainException("Esta solicitação já está com {$other->professional->name}. Cancele ou troque aquela visita antes.");
        }
    }

    private function assertStatus(Visit $visit, VisitStatus $expected, string $message): void
    {
        if ($visit->status !== $expected) {
            throw new DomainException($message);
        }
    }

    /**
     * Visitas ativas do instalador no intervalo [início, fim). Dois serviços de um dia ou mais: bloqueia.
     * Se algum dos dois é de menos de um dia, a data é dividida: devolve o aviso (não bloqueia).
     */
    private function assertFree(int $professionalId, CarbonImmutable $startsAt, CarbonImmutable $endsAt, bool $short, ?int $ignoreVisitId = null): ?string
    {
        $overlapping = Visit::where('professional_id', $professionalId)
            ->whereIn('status', VisitStatus::ACTIVE)
            ->where('starts_at', '<=', $endsAt)
            ->where('ends_at', '>=', $startsAt)
            ->when($ignoreVisitId, fn ($q) => $q->whereKeyNot($ignoreVisitId))
            ->with('serviceRequest.service')
            ->get();

        if (!$short && ($conflict = $overlapping->firstWhere('shares_day', false))) {
            throw new DomainException("O instalador já tem serviço de dia inteiro em {$conflict->period_label}. Escolha outro dia ou instalador.");
        }

        return $overlapping->isEmpty() ? null
            : 'Atenção: o instalador já tem outro serviço nesse período (' . $overlapping->map(fn ($v) => ($v->serviceRequest?->service?->name ?? 'Visita') . ', ' . $v->period_label)->implode('; ')
              . '). Serviços de menos de um dia podem dividir a data; confira se dá tempo.';
    }

    private function lockVisit(Visit $visit): Visit
    {
        return Visit::whereKey($visit->id)->lockForUpdate()->firstOrFail();
    }

    /**
     * Trava da agenda da empresa + transação. A restrição do PostgreSQL vira a mesma mensagem de conflito.
     */
    private function withAgendaLock(callable $callback)
    {
        try {
            return Cache::lock('visits:' . Company::id(), 30)->block(self::$lockWaitSeconds, function () use ($callback) {
                return DB::transaction($callback);
            });
        } catch (LockTimeoutException $e) {
            throw new DomainException('A agenda está sendo atualizada neste momento. Tente novamente.');
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) === '23P01') { // exclusion_violation (PostgreSQL)
                throw new DomainException('O instalador já tem serviço de dia inteiro nesse período. Escolha outro dia ou instalador.');
            }
            throw $e;
        }
    }
}
