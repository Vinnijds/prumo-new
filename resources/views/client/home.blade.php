<x-client-layout showBottomNav="true">
    <div class="portal-home">
        <x-portal-hero :title="'Olá, ' . explode(' ', auth()->user()->name)[0] . '!'"
            detail="Acompanhe suas solicitações e visitas técnicas." action="Solicitar visita técnica" :href="route('app.service_requests.create')" />
        @foreach (['success' => 'bg-green-50 border-green-200 text-green-700', 'info' => 'bg-brand/10 border-brand/20 text-brand'] as $key => $classes)
            @if (session($key))
                <div class="border px-4 py-3 rounded-xl mb-6 font-bold text-sm {{ $classes }}">{{ session($key) }}</div>
            @endif
        @endforeach

        <div class="home-columns">
            <section>
                <h2 class="text-lg font-bold text-gray-900 mb-4">Próxima visita</h2>

                @if ($nextVisit)
                    <x-ticket class="mb-2"
                        :day="\Illuminate\Support\Str::ucfirst($nextVisit->starts_at->translatedFormat('l, d \d\e F'))"
                        :hour="$nextVisit->starts_at->format('d/m')"
                        :until="$nextVisit->spansDays() ? 'até ' . $nextVisit->ends_at->translatedFormat('l, d/m') : 'serviço de um dia'">
                        <span class="font-bold text-gray-900">{{ $nextVisit->serviceRequest->service->name }}</span>@if ($nextVisit->serviceRequest->service->name !== $nextVisit->kind->label()) · {{ $nextVisit->kind->label() }}@endif<br>
                        {{ $nextVisit->serviceRequest->location->street_line }}<br>
                        <span class="inline-flex items-center gap-2 mt-1">com <x-avatar :user="$nextVisit->professional" size="w-6 h-6 text-[10px]" /> {{ $nextVisit->professional->name }}</span>
                        <x-slot name="actions">
                            <a href="{{ route('app.service_requests.show', $nextVisit->service_request_id) }}" class="py-3.5 text-center text-brand hover:bg-gray-50 rounded-b-2xl">Acompanhar a solicitação</a>
                        </x-slot>
                    </x-ticket>
                @else
                    <div class="bg-white rounded-3xl p-8 shadow-sm text-center mb-8 border-dashed border-2 border-gray-200">
                        <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <h3 class="font-bold text-gray-900 mb-1">Nenhuma visita marcada</h3>
                        <p class="text-sm text-gray-500">Quando a empresa agendar, a visita aparece aqui.</p>
                    </div>
                @endif

            </section>
            <section>
                @if ($requests->isNotEmpty())
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-lg font-bold text-gray-900">Em andamento</h2>
                        <a href="{{ route('app.service_requests.index') }}" class="text-sm font-bold text-brand">Ver todas</a>
                    </div>
                    <div class="space-y-4">
                        @foreach ($requests as $item)
                            @include('client.partials.request-card', ['item' => $item])
                        @endforeach
                    </div>
                @else
                    <h2 class="text-lg font-bold mb-4">Em andamento</h2>
                    <p class="bg-white border border-gray-100 rounded-2xl p-5 text-sm text-gray-500">Você não tem solicitações em andamento.</p>
                @endif
            </section>
        </div>
    </div>
</x-client-layout>
