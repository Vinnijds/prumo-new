<x-app-layout>
    <x-portal-hero title="Painel de controle" detail="Acompanhe as solicitações e a agenda da equipe."
        action="Abrir agenda" :href="route('admin.visits.index')" />

    @php
        $cards = [
            ['Aguardando análise', $pending, route('admin.service_requests.index', ['situacao' => 'pending']), 'M12 8v4l3 2 M21 12a9 9 0 11-18 0 9 9 0 0118 0'],
            ['A agendar', $toSchedule, route('admin.service_requests.index', ['situacao' => 'accepted']), 'M4 8h16 M8 3v4m8-4v4 M4 6h16v15H4z M9 14h6m-3-3v6'],
            ['Visitas em 7 dias', $weekVisits, route('admin.visits.index'), 'M3 19h18 M6 16v-4m6 4V7m6 9V4'],
            ['Concluídas no mês', $completedMonth, route('admin.visits.index', ['de' => now()->startOfMonth()->toDateString(), 'ate' => now()->toDateString()]), 'M21 12a9 9 0 11-18 0 9 9 0 0118 0 M8 12l3 3 5-6'],
        ];
    @endphp

    <h2 class="section-title">Resumo da operação</h2>
    <div class="metrics">
        @foreach ($cards as [$label, $value, $url, $icon])
            <a href="{{ $url }}" class="metric bg-white">
                <span class="metric-top"><span class="metric-icon"><svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}" /></svg></span><span class="metric-arrow link-arrow" aria-hidden="true"></span></span>
                <strong>{{ $value }}</strong>
                <span class="text-sm text-gray-600">{{ $label }}</span>
            </a>
        @endforeach
    </div>

    @unless ($areaRestricted)
        <div class="area-note text-sm">
            O atendimento está disponível em todos os municípios.
            <a href="{{ route('admin.service_areas.index') }}" class="font-bold underline">Definir área de atendimento</a>
        </div>
    @endunless

    <div class="dashboard-columns">
        <section id="agenda-semana" class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-black text-gray-900">Agenda da semana</h2>
                <a href="{{ route('admin.visits.index', ['de' => $selectedDay->toDateString(), 'ate' => $selectedDay->toDateString()]) }}" class="shrink-0 px-3 py-1 rounded-full bg-brand/10 text-xs font-bold text-brand hover:bg-brand hover:text-white transition">Agenda</a>
            </div>
            <nav class="week-picker" aria-label="Dia da agenda">
                @foreach ($days as $day)
                    <a href="{{ route('dashboard', ['dia' => $loop->index]) }}#agenda-semana"
                        aria-label="{{ $day->translatedFormat('l, d \d\e F') }}" @if ($day->isSameDay($selectedDay)) aria-current="date" @endif>
                        <span>{{ $loop->first ? 'Hoje' : rtrim($day->translatedFormat('D'), '.') }}</span><strong>{{ $day->format('d') }}</strong>
                    </a>
                @endforeach
            </nav>
            @forelse ($dayVisits as $visit)
                <a href="{{ route('admin.service_requests.show', $visit->service_request_id) }}" class="group flex items-start gap-4 py-3.5 border-t border-gray-100 first:border-t-0 hover:bg-gray-50/90 -mx-2.5 px-2.5 rounded-2xl transition">
                    <span class="font-black text-gray-900 tabular-nums w-12 shrink-0">{{ $visit->starts_at->format('d/m') }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-bold text-gray-900 group-hover:text-brand truncate transition-colors">{{ $visit->serviceRequest->service->name }} · {{ $visit->serviceRequest->location->city }}</span>
                        <span class="block text-sm text-gray-500 truncate">{{ $visit->serviceRequest->customer->name }} · {{ $visit->professional->name }}</span>
                    </span>
                    <span class="text-xs font-bold px-2.5 py-1 rounded-full shrink-0 {{ $visit->status->badgeClasses() }}">{{ $visit->status->label() }}</span>
                </a>
            @empty
                <p class="text-sm text-gray-500 rounded-2xl bg-gray-50/80 border border-dashed border-gray-200 px-4 py-5 text-center mt-2">Nenhuma visita marcada para este dia.</p>
            @endforelse
        </section>

        <section class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-lg font-black text-gray-900">Solicitações pendentes</h2>
                <a href="{{ route('admin.service_requests.index') }}" class="shrink-0 px-3 py-1 rounded-full bg-brand/10 text-xs font-bold text-brand hover:bg-brand hover:text-white transition">Ver todas</a>
            </div>
            @forelse ($oldestPending as $item)
                <a href="{{ route('admin.service_requests.show', $item) }}" class="group flex items-start justify-between gap-4 py-3.5 border-t border-gray-100 first:border-t-0 hover:bg-gray-50/90 -mx-2.5 px-2.5 rounded-2xl transition">
                    <span class="min-w-0">
                        <span class="block font-bold text-gray-900 group-hover:text-brand truncate transition-colors">#{{ $item->id }} · {{ $item->service->name }}</span>
                        <span class="block text-sm text-gray-500 truncate">{{ $item->customer->name }} · {{ $item->location->city }}/{{ $item->location->state }}</span>
                        @if ($item->pending_interests_count)
                            <span class="inline-block mt-1.5 text-xs font-bold px-2.5 py-0.5 rounded-full bg-brand/15 text-brand">{{ $item->pending_interests_count === 1 ? '1 instalador pediu' : $item->pending_interests_count . ' pediram' }}</span>
                        @endif
                    </span>
                    <span class="text-xs text-gray-500 shrink-0">{{ $item->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="text-sm text-gray-500 rounded-2xl bg-gray-50/80 border border-dashed border-gray-200 px-4 py-5 text-center">Nenhuma solicitação aguardando análise.</p>
            @endforelse
        </section>
    </div>
</x-app-layout>
