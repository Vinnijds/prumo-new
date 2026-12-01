<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Enums\VisitStatus;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Services\VisitScheduler;
use App\Support\Company;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Agenda de visitas da empresa: visão por período e instalador, e as ações sobre cada visita
 * (agendar, reagendar, trocar instalador, cancelar e registrar a execução).
 */
class VisitController extends Controller
{
    /** Maior duração de um serviço, em dias de expediente (também limita o custo do calendário). */
    public const MAX_DAYS = 60;

    public function __construct(private VisitScheduler $scheduler)
    {
    }

    /**
     * Agenda do instalador para o calendário visual: dias, blocos de 2h livres/ocupados e o término de cada início.
     * Com ?visita=ID (reagendamento), a própria visita não conta como ocupação.
     */
    public function index(Request $request)
    {
        $from = $this->date($request->query('de')) ?? CarbonImmutable::today();
        $to = $this->date($request->query('ate')) ?? $from->addDays(6);
        if ($to->lt($from)) {
            $to = $from;
        }

        $professionals = User::professionals()->orderBy('name')->get();
        $professionalId = $request->integer('instalador') ?: null;

        $visits = Visit::with(['serviceRequest.customer', 'serviceRequest.service', 'serviceRequest.location', 'professional'])
            ->where('starts_at', '<=', $to->endOfDay())
            ->where('ends_at', '>=', $from->startOfDay())
            ->when($professionalId, fn ($q) => $q->where('professional_id', $professionalId))
            ->when(!$request->boolean('todas'), fn ($q) => $q->whereIn('status', [...VisitStatus::ACTIVE, VisitStatus::Completed->value]))
            ->orderByDesc('starts_at') // mais recentes em cima
            ->get()
            ->groupBy(fn (Visit $visit) => $visit->starts_at->toDateString());

        $colors = \App\Support\CalendarStyle::colors(User::withTrashed()->professionals()->get());

        return view('admin.visits.index', compact('visits', 'from', 'to', 'professionals', 'professionalId', 'colors'));
    }

    public function cancel(Request $request, Visit $visit)
    {
        $this->authorize('manage', $visit);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [], ['reason' => 'motivo']);

        return $this->act(fn () => $this->scheduler->cancel($visit, $data['reason'], auth()->user()), 'Visita cancelada. O horário foi liberado.');
    }

    /** Registro da execução pelo admin (quando o instalador não registrou pelo app). */
    public function status(Request $request, Visit $visit)
    {
        $this->authorize('manage', $visit);
        $data = $request->validate([
            'status' => ['required', Rule::in(['in_progress', 'arrived', 'completed', 'no_show'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        return $this->act(fn () => match ($data['status']) {
            'in_progress' => $this->scheduler->start($visit, auth()->user()),
            'arrived' => $this->scheduler->arrive($visit, auth()->user()),
            'completed' => $this->scheduler->complete($visit, auth()->user(), $data['notes'] ?? null),
            'no_show' => $this->scheduler->noShow($visit, auth()->user(), $data['notes'] ?? null),
        }, 'Situação da visita atualizada.');
    }

    private function act(callable $action, string $message)
    {
        try {
            $action();
        } catch (DomainException $e) {
            return back()->withErrors(['visit' => $e->getMessage()])->withInput();
        }

        return back()->with('success', $message)->with('warning', $this->scheduler->warning);
    }

    private function date(?string $value): ?CarbonImmutable
    {
        return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? CarbonImmutable::parse($value) : null;
    }
}
