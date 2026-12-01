{{-- Cartão de uma solicitação do cliente: abre o acompanhamento completo. --}}
@php($next = $item->activeVisits->first())
<a href="{{ route('app.service_requests.show', $item) }}" class="block bg-white p-5 rounded-3xl shadow-sm border border-gray-100 hover:border-gray-200 active:scale-[0.99] transition">
    <div class="flex justify-between items-start gap-3">
        <div class="min-w-0">
            @if ($next)
                <span class="inline-block px-3 py-1 bg-brand/10 text-brand text-xs font-bold rounded-full mb-2">
                    {{ $next->period_label }}
                </span>
            @endif
            <h3 class="text-lg font-black text-gray-900">{{ $item->service->name }}</h3>
            <p class="text-sm font-medium text-gray-500 truncate">{{ $item->location->street_line }}</p>
        </div>
        <svg class="w-5 h-5 text-gray-300 flex-shrink-0 mt-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
    </div>
    <div class="pt-4 mt-4 border-t border-gray-100 flex justify-between items-center gap-3">
        @php($customerStatus = $item->customerStatus())
        <span class="text-xs font-bold px-3 py-1 rounded-full {{ $customerStatus->badgeClasses() }}">{{ $customerStatus->label() }}</span>
        <span class="text-xs font-bold text-gray-400">Pedido em {{ $item->created_at->format('d/m/Y') }}</span>
    </div>
</a>
