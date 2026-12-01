<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Enums\ServiceRequestStatus;
use App\Enums\VisitKind;
use App\Models\ServiceRequest;
use App\Services\ServiceRequestWorkflow;
use DomainException;
use Illuminate\Http\Request;

/**
 * Análise das solicitações pela empresa: lista por situação, detalhe, aceite, recusa,
 * cancelamento, conclusão e novo link de acompanhamento.
 */
class ServiceRequestController extends Controller
{
    public function __construct(private ServiceRequestWorkflow $workflow)
    {
    }

    public function index(Request $request)
    {
        $status = ServiceRequestStatus::tryFrom((string) $request->query('situacao')) ?? ServiceRequestStatus::Pending;

        $counts = ServiceRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        // Quantas solicitações de cada situação têm instalador pedindo para assumir (sinal nas abas)
        $waitingRelease = ServiceRequest::whereHas('pendingInterests')->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        $requests = ServiceRequest::with(['customer', 'service', 'location', 'activeVisits.professional', 'pendingInterests.professional'])
            ->where('status', $status)
            ->withCount('pendingInterests')
            ->orderByDesc('pending_interests_count')
            ->orderBy($status === ServiceRequestStatus::Pending ? 'created_at' : 'updated_at', $status === ServiceRequestStatus::Pending ? 'asc' : 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.requests.index', compact('requests', 'status', 'counts', 'waitingRelease'));
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorize('manage', $serviceRequest);

        $serviceRequest->load(['customer', 'service', 'location', 'visits.professional', 'events.actor', 'events.visit', 'internalNotes.author', 'customerUpdates.author', 'customerUpdates.attachments', 'interests.professional']);
        $professionals = User::professionals()->where('status', 'active')->orderBy('name')->get();
        $kinds = VisitKind::cases();

        return view('admin.requests.show', compact('serviceRequest', 'professionals', 'kinds'));
    }

    public function release(ServiceRequest $serviceRequest, \App\Models\ServiceRequestInterest $interest)
    {
        return $this->act($serviceRequest, fn () => app(\App\Services\VisitScheduler::class)->release($serviceRequest, $interest, auth()->user()),
            "Liberada para {$interest->professional->name}. Agora ele escolhe o dia da visita.");
    }

    public function revokeRelease(ServiceRequest $serviceRequest)
    {
        return $this->act($serviceRequest, fn () => app(\App\Services\VisitScheduler::class)->revokeRelease($serviceRequest, auth()->user()),
            'Liberação retirada. Os outros pedidos voltaram a aguardar.');
    }

    public function accept(ServiceRequest $serviceRequest)
    {
        return $this->act($serviceRequest, fn () => $this->workflow->accept($serviceRequest, auth()->user()), 'Solicitação aceita. Agende a visita quando quiser.');
    }

    public function reject(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [], ['reason' => 'motivo']);

        return $this->act($serviceRequest, fn () => $this->workflow->reject($serviceRequest, auth()->user(), $data['reason']), 'Solicitação recusada.');
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']], [], ['reason' => 'motivo']);

        return $this->act($serviceRequest, fn () => $this->workflow->cancel($serviceRequest, auth()->user(), $data['reason']), 'Solicitação cancelada.');
    }

    public function complete(ServiceRequest $serviceRequest)
    {
        return $this->act($serviceRequest, fn () => $this->workflow->complete($serviceRequest, auth()->user()), 'Solicitação concluída.');
    }

    private function act(ServiceRequest $serviceRequest, callable $action, string $message)
    {
        $this->authorize('manage', $serviceRequest);

        try {
            $action();
        } catch (DomainException $e) {
            return back()->withErrors(['action' => $e->getMessage()]);
        }

        return back()->with('success', $message);
    }
}
