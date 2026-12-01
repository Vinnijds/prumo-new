<?php

namespace App\Http\Controllers\Installer;

use App\Http\Controllers\Controller;
use App\Enums\VisitKind;
use App\Enums\VisitStatus;
use App\Models\ServiceRequest;
use App\Models\Visit;
use App\Services\VisitAvailability;
use App\Services\VisitScheduler;
use App\Services\WorkCalendar;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * O profissional para quem a solicitação foi liberada escolhe o dia da visita (só o dia, sem horário) e,
 * enquanto ela não começou, pode mudar o dia. A duração vem do serviço.
 */
class InstallerScheduleController extends Controller
{
    public function __construct(private VisitScheduler $scheduler, private VisitAvailability $availability, private WorkCalendar $calendar)
    {
    }

    /** Tela de escolha do dia (nova visita, ou ?visita= para mudar o dia de uma marcada). */
    public function create(Request $request, ServiceRequest $serviceRequest)
    {
        $this->assertReleased($request, $serviceRequest);
        $visit = $this->ownScheduledVisit($request, $serviceRequest);
        $serviceRequest->load(['service', 'location']);

        return view('installer.schedule', [
            'serviceRequest' => $serviceRequest,
            'visit' => $visit,
            'serviceDays' => $this->daysOf($serviceRequest, $visit),
        ]);
    }

    /** Dias da agenda do próprio profissional (JSON para a tela de escolha). */
    public function availability(Request $request, ServiceRequest $serviceRequest)
    {
        $this->assertReleased($request, $serviceRequest);
        $visit = $this->ownScheduledVisit($request, $serviceRequest);
        return response()->json($this->availability->forProfessional($request->user()->id, $this->daysOf($serviceRequest, $visit), $visit?->id));
    }

    public function store(Request $request, ServiceRequest $serviceRequest)
    {
        $this->assertReleased($request, $serviceRequest);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'kind' => ['required', Rule::enum(VisitKind::class)],
        ], [], ['date' => 'dia', 'kind' => 'tipo de visita']);

        return $this->act(fn () => $this->scheduler->schedule($serviceRequest, $request->user(), CarbonImmutable::parse($data['date']),
            $this->calendar->serviceDays($serviceRequest->service), VisitKind::from($data['kind']), null, $request->user()),
            'Visita marcada. O cliente já vê o dia na agenda dele.');
    }

    public function reschedule(Request $request, Visit $visit)
    {
        $this->authorize('work', $visit);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']], [], ['date' => 'dia']);

        return $this->act(fn () => $this->scheduler->reschedule($visit, CarbonImmutable::parse($data['date']), $request->user()),
            'Dia da visita alterado.');
    }

    /** Dias do serviço (0 = menos de 1 dia): os da visita, ao mudar o dia; senão os do serviço. */
    private function daysOf(ServiceRequest $serviceRequest, ?Visit $visit): int
    {
        return $visit ? ($visit->shares_day ? 0 : (int) $visit->work_days) : $this->calendar->serviceDays($serviceRequest->service);
    }

    private function assertReleased(Request $request, ServiceRequest $serviceRequest): void
    {
        abort_unless($request->user()->status === 'active' && $serviceRequest->releasedTo() === $request->user()->id, 403);
    }

    private function ownScheduledVisit(Request $request, ServiceRequest $serviceRequest): ?Visit
    {
        $id = $request->integer('visita');

        return $id ? $serviceRequest->visits()->whereKey($id)->where('professional_id', $request->user()->id)
            ->where('status', VisitStatus::Scheduled)->first() : null;
    }

    private function act(callable $action, string $message)
    {
        try {
            $visit = $action();
        } catch (DomainException $e) {
            return back()->withErrors(['visit' => $e->getMessage()])->withInput();
        }

        return redirect()->route('app.visits.show', $visit)->with('success', $message)->with('warning', $this->scheduler->warning);
    }
}
