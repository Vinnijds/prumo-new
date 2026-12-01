<x-app-layout>
    <x-slot name="header">Visão geral</x-slot>

    @php
        $VS = \App\Enums\VisitStatus::class;
        $prev = $month->subMonth()->format('Y-m');
        $next = $month->addMonth()->format('Y-m');
        $monthName = \Illuminate\Support\Str::ucfirst($month->translatedFormat('F \d\e Y'));
        // Como cada situação aparece no símbolo e no balão
        $statusText = [
            $VS::Scheduled->value => 'Agendado com',
            $VS::InProgress->value => 'Fazendo agora',
            $VS::Completed->value => 'Feito por',
        ];
    @endphp

    {{-- Mês e totais --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.overview', ['mes' => $prev]) }}" class="w-10 h-10 rounded-xl bg-white border border-gray-100 shadow-sm flex items-center justify-center text-gray-700 hover:text-gray-900" aria-label="Mês anterior">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <h2 class="text-xl font-black text-gray-900 min-w-[12rem] text-center">{{ $monthName }}</h2>
            <a href="{{ route('admin.overview', ['mes' => $next]) }}" class="w-10 h-10 rounded-xl bg-white border border-gray-100 shadow-sm flex items-center justify-center text-gray-700 hover:text-gray-900" aria-label="Próximo mês">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
            </a>
            @unless ($month->isSameMonth(now()))
                <a href="{{ route('admin.overview') }}" class="ml-2 px-4 py-2 rounded-xl bg-brand text-white text-sm font-bold shadow-sm">Hoje</a>
            @endunless
        </div>
        <div class="flex flex-wrap gap-2 text-sm font-bold">
            <span class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-800">{{ $counts['scheduled'] }} agendados</span>
            <span class="px-4 py-2 rounded-xl bg-yellow-50 text-yellow-800">{{ $counts['in_progress'] }} em andamento</span>
            <span class="px-4 py-2 rounded-xl bg-green-50 text-green-800">{{ $counts['completed'] }} feitos</span>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-4 gap-6">
        {{-- Calendário do mês --}}
        <section class="xl:col-span-3 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-visible">
            <div class="grid grid-cols-7 border-b border-gray-100 text-xs font-bold text-gray-500">
                @foreach (['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'] as $weekday)
                    <div class="px-2 py-3 text-center">{{ $weekday }}</div>
                @endforeach
            </div>

            @foreach ($weeks as $week)
                <div class="grid grid-cols-7 border-b border-gray-100 last:border-0">
                    @foreach ($week as $col => $cell)
                        @php $isToday = $cell['date']->isToday(); @endphp
                        <div class="min-h-[7.5rem] p-1.5 sm:p-2 border-r border-gray-100 last:border-r-0 {{ $cell['inMonth'] ? '' : 'opacity-40' }} {{ $cell['open'] ? '' : 'bg-gray-50' }}">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-sm font-black {{ $isToday ? 'w-7 h-7 rounded-full bg-brand text-white flex items-center justify-center' : 'text-gray-900' }}">{{ $cell['date']->day }}</span>
                                @unless ($cell['open'])
                                    <span class="text-[10px] font-bold text-gray-400 hidden sm:inline">folga</span>
                                @endunless
                            </div>

                            <div class="flex flex-wrap gap-1">
                                @foreach ($cell['visits'] as $item)
                                    @php
                                        $visit = $item['visit'];
                                        $request = $visit->serviceRequest;
                                        $color = $colors[$visit->professional_id] ?? '#64748B';
                                        $icon = $icons[$request->service_id] ?? \App\Support\CalendarStyle::ICON_SET['sun'][1];
                                    @endphp
                                    <div class="relative group">
                                        <a href="{{ route('admin.service_requests.show', $request) }}"
                                           class="relative w-7 h-7 sm:w-8 sm:h-8 rounded-lg flex items-center justify-center text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-brand {{ $visit->status === $VS::Completed ? 'opacity-70' : '' }}"
                                           style="background-color: {{ $color }}"
                                           aria-label="{{ $request->service->name }}: {{ $request->customer->name }}, {{ $request->location->city }}. {{ $statusText[$visit->status->value] }} {{ $visit->professional->name }}">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"></path></svg>
                                            @if ($visit->status === $VS::Completed)
                                                <span class="absolute -bottom-1 -right-1 w-3.5 h-3.5 rounded-full bg-green-500 border-2 border-white flex items-center justify-center" aria-hidden="true">
                                                    <svg class="w-2 h-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7"/></svg>
                                                </span>
                                            @elseif ($visit->status === $VS::InProgress)
                                                <span class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-yellow-400 border-2 border-white animate-pulse" aria-hidden="true"></span>
                                            @endif
                                        </a>

                                        {{-- Balão ao passar o mouse (ou ao focar pelo teclado) --}}
                                        <div role="tooltip" class="pointer-events-none absolute z-30 bottom-full mb-2 w-64 rounded-xl bg-gray-900 text-white text-xs p-3 shadow-xl hidden group-hover:block group-focus-within:block {{ $col >= 4 ? 'right-0' : 'left-0' }}">
                                            <p class="font-black text-sm">{{ $request->service->name }}</p>
                                            <p class="text-gray-300">{{ $visit->kind->label() }} · #{{ $request->id }}{{ $item['of'] > 1 ? " · dia {$item['day']} de {$item['of']}" : '' }}</p>
                                            <p class="mt-2"><span class="text-gray-400">Cliente:</span> {{ $request->customer->name }}</p>
                                            <p><span class="text-gray-400">Local:</span> {{ $request->location->street_line }} · {{ $request->location->district }}, {{ $request->location->city }}/{{ $request->location->state }}</p>
                                            <p class="mt-2 flex items-center gap-1.5">
                                                <span class="inline-block w-2.5 h-2.5 rounded-full" style="background-color: {{ $color }}"></span>
                                                <span><span class="text-gray-400">{{ $statusText[$visit->status->value] }}:</span> {{ $visit->professional->name }}</span>
                                            </p>
                                            <p class="text-gray-300 mt-1">{{ $visit->period_label }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </section>

        {{-- Legenda --}}
        <aside class="space-y-6">
            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h2 class="text-xs font-bold text-gray-400 mb-3">Instaladores</h2>
                <ul class="space-y-2">
                    @forelse ($shownProfessionals as $professional)
                        <li class="flex items-center gap-2 text-sm font-bold text-gray-900">
                            <span class="w-4 h-4 rounded-md shrink-0" style="background-color: {{ $colors[$professional->id] }}"></span>
                            <span class="truncate">{{ $professional->name }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-gray-500">Nenhum instalador cadastrado.</li>
                    @endforelse
                </ul>
            </section>

            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
                <h2 class="text-xs font-bold text-gray-400 mb-3">Serviços</h2>
                <ul class="space-y-2">
                    @foreach ($shownServices as $service)
                        <li class="flex items-center gap-2 text-sm font-bold text-gray-900">
                            <span class="w-7 h-7 rounded-lg bg-gray-100 text-gray-700 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icons[$service->id] }}"></path></svg>
                            </span>
                            <span class="truncate">{{ $service->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 text-sm text-gray-600 space-y-2">
                <h2 class="text-xs font-bold text-gray-400 mb-1">Situação</h2>
                <p class="flex items-center gap-2"><span class="w-4 h-4 rounded-md bg-gray-400"></span> Agendado</p>
                <p class="flex items-center gap-2"><span class="relative w-4 h-4 rounded-md bg-gray-400"><span class="absolute -top-1 -right-1 w-2 h-2 rounded-full bg-yellow-400"></span></span> Em andamento</p>
                <p class="flex items-center gap-2"><span class="relative w-4 h-4 rounded-md bg-gray-400 opacity-70"><span class="absolute -bottom-1 -right-1 w-2.5 h-2.5 rounded-full bg-green-500"></span></span> Feito</p>
                <p class="text-xs text-gray-500 pt-2">Serviços longos aparecem em cada dia de trabalho. Dias de folga e horários fora do expediente não contam.</p>
            </section>
        </aside>
    </div>
</x-app-layout>
