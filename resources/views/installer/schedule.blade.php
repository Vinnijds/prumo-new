<x-client-layout showBottomNav="true">
    @php
        $config = [
            'url' => route('app.installer_schedule.availability', [$serviceRequest] + ($visit ? ['visita' => $visit->id] : [])),
            'date' => old('date', $visit?->starts_at->toDateString()),
        ];
    @endphp
    <div class="px-5 pt-8 pb-28" x-data="dayPicker(@js($config))">
        <a href="{{ $visit ? route('app.visits.show', $visit) : route('app.visits.index') }}" class="w-11 h-11 bg-white rounded-full flex items-center justify-center shadow-sm text-gray-900 mb-6" aria-label="Voltar">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
        </a>

        <h1 class="text-2xl font-black text-gray-900">{{ $visit ? 'Mudar o dia' : 'Marcar o dia' }}</h1>
        <p class="text-gray-600 mt-1">{{ $serviceRequest->service->name }}, em {{ $serviceRequest->location->district }} ({{ $serviceRequest->location->city }})</p>
        <dl class="mt-3 grid grid-cols-2 gap-2 text-sm">
            <div class="bg-white rounded-2xl px-3 py-2 border border-gray-100">
                <dt class="text-xs font-bold text-gray-500">Duração</dt>
                <dd class="font-bold text-gray-900">{{ \App\Models\Visit::durationLabel($serviceDays) }}</dd>
            </div>
            <div class="bg-white rounded-2xl px-3 py-2 border border-gray-100">
                <dt class="text-xs font-bold text-gray-500">O cliente prefere</dt>
                <dd class="font-bold text-gray-900">{{ $serviceRequest->preferenceLabel() ?? 'sem preferência' }}</dd>
            </div>
        </dl>

        @if ($errors->any())
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mt-4 font-bold text-sm" role="alert">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ $visit ? route('app.installer_schedule.reschedule', $visit) : route('app.installer_schedule.store', $serviceRequest) }}" class="mt-6 space-y-5">
            @csrf
            @if ($visit) @method('PUT') @endif
            <input type="hidden" name="date" :value="date">

            <p x-show="loading" class="text-sm font-bold text-gray-400" role="status">Carregando a sua agenda…</p>
            <p x-show="failed" x-cloak class="text-sm font-bold text-red-700" role="alert">Não foi possível carregar a sua agenda. Verifique a conexão e abra a tela de novo.</p>
            <p x-show="!loading && !failed && !days.some(d => d.available)" x-cloak class="text-sm font-bold text-gray-600" role="status">Nenhum dia livre nos próximos dois meses. Peça para a empresa retirar a liberação ou ajustar a sua agenda.</p>

            <div x-show="!loading && !failed" x-cloak>
                <div class="flex items-center justify-between mb-2">
                    <p id="day-label" class="text-sm font-bold text-gray-900">Dia de início</p>
                    <div class="flex gap-2">
                        <button type="button" @click="scroll(-1)" aria-label="Dias anteriores" class="w-11 h-11 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                        </button>
                        <button type="button" @click="scroll(1)" aria-label="Próximos dias" class="w-11 h-11 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-700">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                        </button>
                    </div>
                </div>
                <div x-ref="strip" class="-mx-5 px-5 overflow-x-auto pb-1" style="scrollbar-width: none;">
                    <div class="flex gap-2 w-max" role="group" aria-labelledby="day-label">
                        <template x-for="day in days" :key="day.date">
                            <button type="button" @click="date = day.date" :disabled="!day.available" :aria-pressed="date === day.date"
                                    :aria-label="day.weekday + ' ' + day.day + ' de ' + day.month + (!day.open ? ', folga' : (day.available ? (day.warning ? ', divide a data com outro serviço' : '') : ', ocupado'))"
                                    class="relative flex-shrink-0 w-16 py-3 rounded-2xl border-2 text-center transition focus-visible:ring-2 focus-visible:ring-brand"
                                    :class="date === day.date ? 'border-brand bg-brand text-white shadow-sm' : (day.available ? 'border-gray-100 bg-white text-gray-900 hover:border-brand/40' : (day.open ? 'border-dashed border-gray-200 text-gray-400 line-through' : 'border-transparent text-gray-300'))">
                                <span class="block text-xs font-bold" x-text="day.weekday"></span>
                                <span class="block text-xl font-black font-display leading-tight" x-text="day.day"></span>
                                <span class="block text-xs font-bold opacity-70" x-text="day.month"></span>
                                <span x-show="day.occupied.length" class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-yellow-400" aria-hidden="true"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <p class="text-xs text-gray-500 mt-2">Riscado: você já tem serviço de dia inteiro nesse período. Apagado: folga. Ponto amarelo: dia com outro serviço seu.</p>

                {{-- O dia escolhido, como o canhoto de ticket do app --}}
                <div x-show="chosen()" class="mt-5 bg-white rounded-2xl border border-gray-200 border-l-[6px] border-l-brand px-5 py-4" aria-live="polite">
                    <p class="text-sm font-semibold text-brand" x-text="chosen() ? chosen().weekday : ''"></p>
                    <p class="font-display font-extrabold text-6xl leading-[0.9] text-gray-900 tabular-nums mt-1" x-text="chosen() ? short(date) : ''"></p>
                    <p class="text-sm font-semibold text-gray-500 mt-1" x-text="chosen() ? chosen().ends_label : ''"></p>
                </div>
                <p x-show="chosen() && chosen().warning" x-cloak class="mt-2 rounded-2xl bg-yellow-50 text-yellow-800 px-4 py-3 text-sm font-bold" role="status"
                   x-text="chosen() ? 'Você já tem ' + chosen().occupied.join(', ') + ' nesse período. Serviços de menos de um dia podem dividir a data; confira se dá tempo.' : ''"></p>
            </div>

            @unless ($visit)
                <label class="block text-sm"><span class="block font-bold text-gray-700 mb-1">Tipo de visita</span>
                    <select name="kind" class="w-full min-h-[44px] rounded-xl border-gray-300 text-sm">
                        @foreach (\App\Enums\VisitKind::cases() as $kind)
                            <option value="{{ $kind->value }}" @selected(old('kind', 'service') === $kind->value)>{{ $kind->label() }}</option>
                        @endforeach
                    </select>
                </label>
            @endunless

            <button :disabled="!chosen() || sending" @click="sending = true; $el.form.submit()" type="button"
                    class="w-full py-4 rounded-full bg-brand hover:bg-brand-dark text-white font-black text-lg shadow-md disabled:opacity-40 transition"
                    x-text="sending ? 'Salvando…' : @js($visit ? 'Salvar novo dia' : 'Marcar este dia')">{{ $visit ? 'Salvar novo dia' : 'Marcar este dia' }}</button>
        </form>
    </div>

    <script>
        function dayPicker(config) {
            return {
                days: [], loading: true, failed: false, sending: false, date: config.date || null,
                async init() {
                    try {
                        const response = await fetch(config.url, { headers: { Accept: 'application/json' } });
                        if (!response.ok) throw new Error();
                        this.days = (await response.json()).days || [];
                        if (!this.chosen()) this.date = (this.days.find(d => d.available) || {}).date || null;
                    } catch (e) {
                        this.failed = true;
                    } finally {
                        this.loading = false;
                    }
                },
                chosen() { const day = this.days.find(d => d.date === this.date); return day && day.available ? day : null; },
                short(date) { const [y, m, d] = date.split('-'); return d + '/' + m; },
                scroll(direction) {
                    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    this.$refs.strip.scrollBy({ left: direction * this.$refs.strip.clientWidth * 0.8, behavior: reduce ? 'auto' : 'smooth' });
                },
            };
        }
    </script>
</x-client-layout>
