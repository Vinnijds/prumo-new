<x-client-layout showBottomNav="true">
    <div class="portal-home" x-data="{{ $past ? '{}' : 'travelPanel()' }}">
        <x-portal-hero :title="'Olá, ' . explode(' ', auth()->user()->name)[0] . '!'"
            :detail="$past ? 'Consulte o histórico das suas visitas.' : 'Organize os serviços e as visitas da sua agenda.'"
            action="Ver serviços disponíveis" :href="route('app.open_requests.index')" />

        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div class="visit-tabs">
            <a href="{{ route('app.visits.index') }}" class="flex-1 text-center py-2 text-sm font-bold {{ $past ? 'text-gray-500 hover:text-gray-900' : 'bg-white shadow-sm text-gray-900' }}" @unless($past) aria-current="page" @endunless>Próximas</a>
            <a href="{{ route('app.visits.index', ['anteriores' => 1]) }}" class="flex-1 text-center py-2 text-sm font-bold {{ $past ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-900' }}" @if($past) aria-current="page" @endif>Anteriores</a>
        </div>

        @if ($toSchedule->isNotEmpty())
            <a href="#to-schedule-title" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-brand/15 text-sm font-bold text-brand hover:bg-brand hover:text-white transition">{{ $toSchedule->count() }} a agendar ↓</a>
        @endif
        </div>

        <div @class(['installer-columns' => !$past])>
        <section aria-label="Agenda de visitas">
            <h2 class="section-title">{{ $past ? 'Visitas anteriores' : 'Próximas visitas' }}</h2>
        <div @class(['visit-history' => $past])>
        @forelse ($visits as $day => $dayVisits)
            @php($date = \Carbon\Carbon::parse($day))
            <div class="visit-group">
            <h3 class="visit-day-title">
                {{ $date->isToday() ? 'Hoje' : ($date->isTomorrow() ? 'Amanhã' : $date->translatedFormat('l, d/m')) }}
            </h3>
            @foreach ($dayVisits as $visit)
                @php($request = $visit->serviceRequest)
                <a href="{{ route('app.visits.show', $visit) }}" class="block bg-white rounded-3xl p-5 border border-gray-100 shadow-sm mb-3 active:scale-[0.99] transition">
                    <div class="visit-summary">
                        <div class="visit-stamp"><strong>{{ $visit->starts_at->format('d') }}</strong><span>{{ rtrim($visit->starts_at->translatedFormat('M'), '.') }}</span></div>
                        <div class="min-w-0">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold px-2.5 py-1 rounded-full {{ $visit->status->badgeClasses() }}">
                                @if ($visit->status === \App\Enums\VisitStatus::InProgress)
                                    <span class="w-1.5 h-1.5 rounded-full bg-current animate-pulse" aria-hidden="true"></span>
                                @endif
                                {{ $visit->status->label() }}
                            </span>
                            <p class="font-bold text-gray-900 mt-2">{{ $request->service->name }}</p>
                            @if ($request->service->name !== $visit->kind->label())
                                <p class="text-xs text-gray-500">{{ $visit->kind->label() }}</p>
                            @endif
                            <p class="text-sm text-gray-600 mt-2">{{ $request->location->street_line }}</p>
                            <p class="text-sm text-gray-500">{{ $request->location->district }}, {{ $request->location->city }}</p>
                            @if ($visit->spansDays() || $visit->shares_day)
                                <p class="text-xs font-semibold text-gray-500 mt-2">{{ $visit->spansDays() ? $visit->period_label : 'Menos de um dia · pode dividir a data' }}</p>
                            @endif
                        </div>
                        <span class="link-arrow text-gray-400" aria-hidden="true"></span>
                    </div>
                    @unless ($past)
                        @include('installer.partials.travel-result', ['key' => 'visita-' . $visit->id, 'ref' => 'v' . $visit->id, 'url' => route('app.travel.estimate', $visit)])
                    @endunless
                </a>
            @endforeach
            </div>
        @empty
            <div class="bg-white rounded-3xl p-8 shadow-sm text-center border-dashed border-2 border-gray-200">
                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </div>
                <h3 class="font-bold text-gray-900">{{ $past ? 'Nenhuma visita anterior' : 'Nenhuma visita agendada' }}</h3>
                <p class="text-sm text-gray-500 mt-1">{{ $past ? 'As visitas concluídas aparecem aqui.' : 'Quando a empresa agendar uma visita com você, ela aparece aqui.' }}</p>
            </div>
        @endforelse
        </div>
        </section>
        @unless ($past)
        <aside>
        @if ($toSchedule->isNotEmpty())
            <section class="mb-6" aria-labelledby="to-schedule-title">
                <h2 id="to-schedule-title" class="section-title">Liberados para você: escolha o dia</h2>
                @foreach ($toSchedule as $request)
                    <a href="{{ route('app.installer_schedule.create', $request) }}" class="schedule-link block bg-white rounded-2xl p-5 border border-gray-100 mb-3">
                        <p class="font-black text-gray-900">{{ $request->service->name }}</p>
                        <p class="text-sm text-gray-600">{{ $request->location->district }}, {{ $request->location->city }}</p>
                        @if ($preference = $request->preferenceLabel())
                            <p class="text-sm text-gray-600 mt-1">Preferência do cliente: {{ $preference }}</p>
                        @endif
                        <p class="text-sm font-bold text-brand mt-2">Marcar o dia</p>
                    </a>
                @endforeach
            </section>
        @endif

            @include('installer.partials.travel-panel')

        </aside>
        @endunless
        </div>
    </div>
</x-client-layout>
