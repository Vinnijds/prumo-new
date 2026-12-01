<?php

namespace App\Http\Controllers\Installer;

use App\Http\Controllers\Controller;
use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Services\VisitScheduler;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\Request;

/**
 * App do instalador: agenda (só as visitas atribuídas a ele), detalhes da visita com endereço
 * e as ações permitidas a ele (iniciar, sinalizar a conclusão, cliente ausente, mudar a previsão de conclusão).
 * A conclusão sinalizada só vira "Concluída" para o cliente depois que o admin confere e confirma.
 */
class InstallerVisitController extends Controller
{
    public function __construct(private VisitScheduler $scheduler)
    {
    }

    public function index(Request $request)
    {
        $past = $request->boolean('anteriores');
        $today = CarbonImmutable::today();

        $visits = Visit::with(['serviceRequest.service', 'serviceRequest.location', 'serviceRequest.customer'])
            ->where('professional_id', auth()->id())
            ->when($past,
                fn ($q) => $q->where('starts_at', '<', $today)->orderByDesc('starts_at'),
                fn ($q) => $q->where(fn ($q) => $q->where('starts_at', '>=', $today)->orWhere('status', VisitStatus::InProgress))
                    ->whereIn('status', [...VisitStatus::ACTIVE, VisitStatus::Completed->value, VisitStatus::NoShow->value])
                    ->orderBy('starts_at'))
            ->limit(60)
            ->get()
            ->groupBy(fn (Visit $visit) => $visit->starts_at->toDateString());

        // Liberadas para ele e ainda sem visita marcada: falta escolher o dia
        $toSchedule = $past ? collect() : \App\Models\ServiceRequest::with(['service', 'location'])
            ->whereIn('status', [\App\Enums\ServiceRequestStatus::Accepted, \App\Enums\ServiceRequestStatus::Scheduled])
            ->whereHas('interests', fn ($q) => $q->where('professional_id', auth()->id())->where('status', \App\Models\ServiceRequestInterest::ASSIGNED))
            ->whereDoesntHave('visits', fn ($q) => $q->whereIn('status', VisitStatus::ACTIVE))
            ->get()
            ->reject(fn ($request) => $request->awaitingConfirmation());

        return view('installer.index', compact('visits', 'past', 'toSchedule'));
    }

    public function show(Visit $visit)
    {
        $this->authorize('work', $visit);
        $visit->load(['serviceRequest.service', 'serviceRequest.location', 'serviceRequest.customer', 'serviceRequest.internalNotes.author', 'serviceRequest.customerUpdates.author', 'serviceRequest.customerUpdates.attachments']);

        return view('installer.show', compact('visit'));
    }

    /** O instalador muda a previsão de conclusão do próprio serviço (vale na hora para a agenda). */
    public function forecast(Request $request, Visit $visit)
    {
        $day = $request->validate(['ends_on' => ['required', 'date_format:Y-m-d']], [], ['ends_on' => 'previsão de conclusão'])['ends_on'];

        return $this->act($visit, fn () => $this->scheduler->updateForecast($visit, CarbonImmutable::parse($day), auth()->user()), 'Previsão de conclusão atualizada. A agenda já considera a nova data.');
    }

    public function start(Visit $visit)
    {
        return $this->act($visit, fn () => $this->scheduler->start($visit, auth()->user()), 'Saída registrada. O cliente vê que você está a caminho.');
    }

    public function arrive(Visit $visit)
    {
        return $this->act($visit, fn () => $this->scheduler->arrive($visit, auth()->user()), 'Chegada registrada. O cliente vê o serviço em andamento.');
    }

    public function complete(Request $request, Visit $visit)
    {
        $notes = $request->validate(['notes' => ['nullable', 'string', 'max:1000']])['notes'] ?? null;

        return $this->act($visit, fn () => $this->scheduler->complete($visit, auth()->user(), $notes), 'Conclusão enviada. A empresa vai conferir e confirmar para o cliente.');
    }

    public function noShow(Request $request, Visit $visit)
    {
        $notes = $request->validate(['notes' => ['nullable', 'string', 'max:1000']])['notes'] ?? null;

        return $this->act($visit, fn () => $this->scheduler->noShow($visit, auth()->user(), $notes), 'Ausência do cliente registrada.');
    }

    private function act(Visit $visit, callable $action, string $message)
    {
        $this->authorize('work', $visit);

        try {
            $action();
        } catch (DomainException $e) {
            return back()->withErrors(['visit' => $e->getMessage()]);
        }

        return back()->with('success', $message)->with('warning', $this->scheduler->warning);
    }
}
