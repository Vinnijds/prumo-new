<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceRequest;
use App\Services\ServiceAreaChecker;
use App\Services\ServiceRequestWorkflow;
use App\Services\VisitAvailability;
use App\Services\WorkCalendar;
use Carbon\CarbonImmutable;
use App\Support\Address;
use App\Support\Company;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Solicitação de visita pelo cliente: serviço, descrição, contato, endereço do local e, opcionalmente,
 * um horário preferido entre os livres. O horário é só uma sugestão: a empresa analisa, escolhe o
 * instalador e confirma (ou combina outro horário) ao agendar a visita.
 */
class ServiceRequestController extends Controller
{
    public function __construct(
        private ServiceRequestWorkflow $workflow,
        private ServiceAreaChecker $areas,
        private VisitAvailability $availability,
        private WorkCalendar $calendar,
    )
    {
    }

    public function index()
    {
        // Aba Solicitações: em andamento primeiro, encerradas depois
        [$closed, $open] = ServiceRequest::with(['service', 'location', 'activeVisits', 'visits'])
            ->where('customer_id', auth()->id())
            ->latest()
            ->get()
            ->partition(fn ($item) => $item->status->isClosed());

        return view('client.requests.index', ['open' => $open, 'closed' => $closed]);
    }

    public function create()
    {
        $services = Service::active()->orderBy('name')->get();
        $areas = $this->areas->summary();
        $address = Address::fromUser(auth()->user());
        $allowRange = $this->availability->allowsCustomerRange();

        return view('client.requests.create', compact('services', 'areas', 'address', 'allowRange'));
    }

    /** Horários livres para o serviço escolhido (JSON para o formulário de solicitação). */
    public function availability(Request $request)
    {
        $data = $request->validate(['service_id' => ['required', $this->activeService()]]);

        return response()->json($this->availability->forCustomer($this->calendar->serviceDays(Service::findOrFail($data['service_id']))));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'service_id' => ['required', $this->activeService()],
            'description' => ['nullable', 'string', 'max:2000'],
            // Preferência por dia (agenda sem horário): um dia (início = fim) ou, se a empresa permitir, um período
            'preferred_from' => ['nullable', 'date_format:Y-m-d', 'required_with:preferred_until'],
            'preferred_until' => ['nullable', 'date_format:Y-m-d', 'required_with:preferred_from', 'after_or_equal:preferred_from'],
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_phone' => ['required', 'string', 'min:10', 'max:20'],
            'save_address' => ['nullable', 'boolean'],
            // Ponto exato no mapa (opcional): localização do aparelho ou pino marcado pelo cliente
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
        ] + Address::rules(withReference: true), [], Address::attributes() + ['latitude' => 'ponto no mapa', 'longitude' => 'ponto no mapa',
            'service_id' => 'serviço', 'preferred_from' => 'início do período', 'preferred_until' => 'fim do período', 'description' => 'descrição', 'contact_name' => 'nome para contato', 'contact_phone' => 'telefone para contato',
        ]);

        $address = Address::normalize($data);
        $customer = auth()->user();
        $service = Service::findOrFail($data['service_id']);

        // O dia pode ter sido ocupado enquanto o cliente preenchia: confere de novo no servidor
        if (!empty($data['preferred_from']) && $data['preferred_from'] !== $data['preferred_until'] && !$this->availability->allowsCustomerRange()) {
            return back()->withInput()->withErrors(['preferred_from' => 'Escolha um dia só: esta empresa não aceita período.']);
        }
        if (!empty($data['preferred_from']) && !$this->availability->offersPeriodToCustomer($data['preferred_from'], $data['preferred_until'], $this->calendar->serviceDays($service))) {
            return back()->withInput()->withErrors(['preferred_from' => 'Esse dia não está mais disponível. Escolha outro ou envie sem data para a empresa combinar.']);
        }

        try {
            // Com o ponto marcado, o endereço já nasce com a posição (a busca em segundo plano nem é necessária)
            $location = isset($data['latitude']) ? ['latitude' => (float) $data['latitude'], 'longitude' => (float) $data['longitude']] : [];
            $serviceRequest = $this->workflow->submit($customer, $service, $address + $location, [
                'description' => $data['description'] ?? null,
                'preferred_from' => $data['preferred_from'] ?? null,
                'preferred_until' => $data['preferred_until'] ?? null,
                'contact_name' => $data['contact_name'],
                'contact_phone' => preg_replace('/\D/', '', $data['contact_phone']),
            ]);
        } catch (DomainException $e) {
            $areas = $this->areas->summary();

            return back()->withInput()->withErrors(['city' => $e->getMessage() . ($areas ? " Atendemos: {$areas}." : '')]);
        }

        // Endereço do cadastro só muda se o cliente pedir (a solicitação guarda a própria cópia)
        if ($request->boolean('save_address')) {
            $customer->fill(Address::toUserColumns($address))->forceFill(Address::point($data))->save();
        }

        return redirect()->route('app.service_requests.show', $serviceRequest)
            ->with('success', 'Solicitação enviada! A empresa vai analisar e agendar a visita. Acompanhe por aqui.');
    }

    private function activeService()
    {
        return Rule::exists('services', 'id')->where('business_id', Company::id())->where('active', true)->whereNull('deleted_at');
    }

    public function show(ServiceRequest $serviceRequest)
    {
        $this->authorize('view', $serviceRequest);
        // Só as atualizações publicadas para o cliente; anotações internas nunca são carregadas aqui
        $serviceRequest->load(['service', 'location', 'visits.professional', 'events', 'customerUpdates.author', 'customerUpdates.attachments']);

        return view('client.requests.show', compact('serviceRequest'));
    }

    public function cancel(Request $request, ServiceRequest $serviceRequest)
    {
        $this->authorize('view', $serviceRequest);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        if (!$serviceRequest->cancellableByCustomer()) {
            return back()->withErrors(['cancel' => 'Esta solicitação não pode mais ser cancelada.']);
        }

        try {
            $this->workflow->cancel($serviceRequest, auth()->user(), trim('Cancelada pelo cliente. ' . ($data['reason'] ?? '')));
        } catch (DomainException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }

        return back()->with('success', 'Solicitação cancelada.');
    }
}
