<?php

namespace App\Http\Controllers\Installer;

use App\Http\Controllers\Controller;
use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestInterest;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Serviços sem profissional: o profissional vê as solicitações ainda sem visita ativa e pede a atribuição.
 * Pedir não atribui: o admin libera e efetiva ao agendar a visita. Antes disso o profissional só vê
 * o necessário para decidir (serviço, bairro/cidade, descrição e preferência de data), sem dados do cliente.
 */
class OpenRequestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $open = ServiceRequest::open()->with(['service', 'location'])->latest()->limit(50)->get();
        $interests = ServiceRequestInterest::where('professional_id', $user->id)->with('serviceRequest.service', 'serviceRequest.location')
            ->latest()->limit(50)->get();

        return view('installer.open-requests', [
            'open' => $open,
            'interests' => $interests,
            'mine' => $interests->keyBy('service_request_id'),
        ]);
    }

    public function store(Request $request, ServiceRequest $serviceRequest)
    {
        abort_unless($request->user()->status === 'active', 403);

        if (!ServiceRequest::open()->whereKey($serviceRequest->id)->exists()) {
            return back()->withErrors(['interest' => 'Esta solicitação não está mais disponível.']);
        }

        // Função: montar o redirect já grava o erro na sessão, então só monta quando for usar
        $repeated = fn () => back()->withErrors(['interest' => 'Você já pediu esta solicitação.']);
        if (ServiceRequestInterest::where('service_request_id', $serviceRequest->id)->where('professional_id', $request->user()->id)->exists()) {
            return $repeated();
        }

        try {
            // Transação própria: um pedido simultâneo repetido esbarra no índice único sem derrubar o resto
            DB::transaction(fn () => ServiceRequestInterest::create(['service_request_id' => $serviceRequest->id, 'professional_id' => $request->user()->id, 'status' => ServiceRequestInterest::PENDING]));
        } catch (UniqueConstraintViolationException) {
            return $repeated();
        }

        return back()->with('success', 'Pedido enviado. A empresa vai decidir e avisar pela sua agenda.');
    }

    public function destroy(Request $request, ServiceRequest $serviceRequest)
    {
        ServiceRequestInterest::where('service_request_id', $serviceRequest->id)->where('professional_id', $request->user()->id)
            ->where('status', ServiceRequestInterest::PENDING)->delete();

        return back()->with('success', 'Pedido retirado.');
    }
}
