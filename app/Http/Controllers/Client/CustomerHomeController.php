<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequest;
use App\Models\Visit;

/**
 * Início do cliente: próxima visita, pedir uma nova e as solicitações em andamento.
 */
class CustomerHomeController extends Controller
{
    public function index()
    {
        session()->forget('service_request');

        $nextVisit = Visit::with(['serviceRequest.service', 'serviceRequest.location', 'professional'])
            ->whereHas('serviceRequest', fn ($q) => $q->where('customer_id', auth()->id()))
            ->whereIn('status', \App\Enums\VisitStatus::ACTIVE)
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->first();

        $requests = ServiceRequest::with(['service', 'location', 'activeVisits', 'visits'])
            ->where('customer_id', auth()->id())
            ->whereNotIn('status', ['completed', 'rejected', 'cancelled'])
            ->latest()
            ->take(3)
            ->get();

        return view('client.home', compact('nextVisit', 'requests'));
    }
}
