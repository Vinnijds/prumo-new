{{-- Fluxo em passos: sem a barra do app (a seta do topo volta) e com o botão fixo no rodapé --}}
<x-client-layout>
    @php
        // Mesmo visual dos formulários do app (perfil, agendamento)
        $label = 'block text-xs font-bold text-gray-400 uppercase tracking-widest mb-2';
        $field = 'w-full px-4 py-3.5 bg-gray-50 border-0 rounded-2xl font-bold text-gray-900 placeholder:text-gray-400 placeholder:font-medium focus:ring-2 focus:ring-brand transition';
    @endphp

    <div class="px-6 pt-8 pb-40">
        <div class="flex items-center gap-4 mb-8">
            <a href="{{ route('app.home') }}" onclick="if (window.wizardBack && window.wizardBack()) event.preventDefault()"
               class="w-11 h-11 shrink-0 bg-gray-100 rounded-full flex items-center justify-center hover:bg-gray-200 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand" aria-label="Voltar">
                <svg class="w-5 h-5 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold text-gray-500">Nova solicitação · <span id="wizard-progress-text" aria-live="polite">Passo 1 de 5</span></p>
                <h1 class="text-xl font-black text-gray-900">Visita técnica</h1>
                <div class="mt-2 grid grid-cols-5 gap-1" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <span data-wizard-bar="{{ $i }}" class="h-1.5 rounded-full bg-gray-200 transition-colors"></span>
                    @endfor
                </div>
            </div>
        </div>


        @if ($errors->any())
            <div class="bg-red-50 text-red-600 p-4 rounded-xl text-sm font-bold mb-6" role="alert">Revise os campos destacados.</div>
        @endif

        @php
            $errorStep = collect([
                1 => ['service_id', 'description'],
                2 => ['preferred_from', 'preferred_until'],
                3 => ['postal_code', 'street', 'number', 'complement', 'district', 'city', 'state', 'reference', 'latitude', 'longitude'],
                4 => ['contact_name', 'contact_phone'],
            ])->search(fn ($keys) => collect($keys)->contains(fn ($key) => $errors->has($key)));
        @endphp
        <form method="POST" action="{{ route('app.service_requests.store') }}" x-data="requestWizard({{ $errorStep ?: 1 }})" @preferred-day.window="preferred = $event.detail" class="space-y-8">
            @csrf

            <section x-ref="step1" :hidden="step !== 1" x-cloak aria-labelledby="passo-1">
                <span id="passo-1" tabindex="-1" class="sr-only">Passo 1 de 5</span>
            <fieldset class="space-y-3">
                <legend class="text-2xl font-black text-gray-900 leading-tight mb-1">Qual a finalidade da visita?</legend>
                <p class="text-sm text-gray-500 pb-2">São 4 perguntas rápidas. No fim você confere tudo antes de enviar.</p>
                @forelse ($services as $service)
                    <label class="block relative cursor-pointer">
                        <input type="radio" name="service_id" value="{{ $service->id }}" class="peer sr-only" required @checked((int) old('service_id') === $service->id || $services->count() === 1)>
                        <div class="p-5 pr-12 bg-white border-2 border-gray-100 rounded-3xl shadow-sm transition-all hover:border-brand/40 peer-checked:border-brand peer-checked:bg-brand-soft/35 peer-checked:ring-1 peer-checked:ring-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand">
                            <h3 class="text-lg font-black text-gray-900">{{ $service->name }}</h3>
                            @if ($service->description)
                                <p class="text-gray-500 text-sm mt-1">{{ $service->description }}</p>
                            @endif
                        </div>
                        <div class="absolute top-5 right-5 w-6 h-6 rounded-full bg-brand text-white flex items-center justify-center opacity-0 peer-checked:opacity-100 transition-opacity" aria-hidden="true">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                        </div>
                    </label>
                @empty
                    <div class="text-center py-10 text-gray-500">Nenhum serviço disponível no momento.</div>
                @endforelse
                <x-input-error :messages="$errors->get('service_id')" />

                <div class="pt-3">
                    <label for="description" class="{{ $label }}">Detalhes <span class="normal-case tracking-normal font-medium">(opcional)</span></label>
                    <textarea id="description" name="description" rows="3" maxlength="2000" class="{{ $field }}" placeholder="Ex: telhado de cerâmica, conta de luz média de R$ 400">{{ old('description') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-1" />
                </div>
            </fieldset>
            </section>

            <section x-ref="step2" :hidden="step !== 2" x-cloak aria-labelledby="passo-2">
                <span id="passo-2" tabindex="-1" class="sr-only">Passo 2 de 5</span>
            {{-- Preferência de data: só dias e horários livres; é uma sugestão que a empresa confirma --}}
            {{-- min-w-0: fieldset não encolhe abaixo do conteúdo por padrão; sem isso a fila de dias estica a tela e não rola --}}
            <fieldset class="space-y-4 min-w-0" @wizard-step.window="setTimeout(() => edges(), 50)" x-data="preferredSlot(@js(route('app.service_requests.availability')), @js(['from' => old('preferred_from'), 'until' => old('preferred_until')]), @js($allowRange))">
                <legend class="text-2xl font-black text-gray-900 leading-tight mb-1">Quando seria melhor? <span class="block text-sm font-bold text-gray-500 mt-1">Opcional</span></legend>
                <p class="text-sm text-gray-500">Estes são os dias disponíveis na agenda. A data depende da confirmação da empresa, que pode combinar outro dia com você.</p>
                <input type="hidden" name="preferred_from" :value="from">
                <input type="hidden" name="preferred_until" :value="until || from">

                <p x-show="state === 'idle'" class="text-sm font-bold text-gray-400">Escolha a finalidade da visita para ver os dias disponíveis.</p>
                <p x-show="state === 'loading'" x-cloak class="text-sm font-bold text-gray-400" role="status">Buscando dias disponíveis…</p>
                <p x-show="state === 'error'" x-cloak class="text-sm font-bold text-gray-500" role="status">Não foi possível carregar os dias agora. Envie sem data: a empresa combina com você.</p>
                <p x-show="state === 'empty'" x-cloak class="text-sm font-bold text-gray-500" role="status">Sem dias disponíveis nas próximas semanas. Envie mesmo assim: a empresa combina o dia com você.</p>

                <div x-show="state === 'ready'" x-cloak class="space-y-4">
                    @if ($allowRange)
                        <div class="flex gap-1 p-1 bg-gray-100 rounded-xl" role="group" aria-label="Tipo de preferência">
                            <button type="button" @click="setMode('day')" :aria-pressed="mode === 'day'" class="flex-1 py-2 rounded-xl text-sm font-bold" :class="mode === 'day' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500'">Um dia</button>
                            <button type="button" @click="setMode('range')" :aria-pressed="mode === 'range'" class="flex-1 py-2 rounded-xl text-sm font-bold" :class="mode === 'range' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500'">Um período</button>
                        </div>
                        <p x-show="mode === 'range'" class="text-sm text-gray-500">Toque no primeiro e no último dia: qualquer dia entre eles serve para você.</p>
                    @endif

                    <div class="flex items-center justify-between">
                        <p class="text-sm font-bold text-gray-900" x-text="mode === 'range' ? 'Escolha os dias' : 'Escolha o dia'"></p>
                        <div class="flex gap-2">
                            <button type="button" @click="scroll(-1)" :disabled="atStart" aria-label="Dias anteriores" class="w-11 h-11 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-700 transition-opacity disabled:opacity-30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                            </button>
                            <button type="button" @click="scroll(1)" :disabled="atEnd" aria-label="Próximos dias" class="w-11 h-11 rounded-full bg-white border border-gray-200 flex items-center justify-center text-gray-700 transition-opacity disabled:opacity-30 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                        </div>
                    </div>

                    <div x-ref="strip" @scroll.passive="edges()" class="-mx-6 px-6 overflow-x-auto pb-1 select-none cursor-grab active:cursor-grabbing snap-x" style="scrollbar-width: none;"
                         @mousedown="dragStart($event)" @mousemove.window="dragMove($event)" @mouseup.window="dragEnd()"
                         @click.capture="if (dragged) { $event.preventDefault(); $event.stopPropagation(); }" @dragstart.prevent>
                        <div class="flex gap-2 w-max" role="group" aria-label="Dia">
                            <template x-for="day in days" :key="day.date">
                                <button type="button" @click="pickDay(day)" :aria-pressed="isDayOn(day)" :aria-label="day.weekday + ' ' + day.day + ' de ' + day.month"
                                        class="flex-shrink-0 w-16 py-3 rounded-2xl border-2 text-center transition snap-start scroll-ml-6 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                                        :class="isDayOn(day) ? 'border-brand bg-brand text-white shadow-sm' : (inRange(day) ? 'border-brand/50 bg-brand/10 text-gray-900' : 'border-gray-100 bg-white text-gray-900 hover:border-brand/40')">
                                    <span class="block text-xs font-bold" x-text="day.weekday"></span>
                                    <span class="block text-xl font-black font-display leading-tight" x-text="day.day"></span>
                                    <span class="block text-xs font-bold opacity-70" x-text="day.month"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div x-show="label()" class="flex items-center justify-between gap-3 bg-brand/10 rounded-2xl px-4 py-3">
                        <p class="text-sm font-bold text-gray-900">Preferência: <span x-text="label()"></span> <span class="font-medium text-gray-600">· sujeita à confirmação</span></p>
                        <button type="button" @click="clear()" class="text-sm font-bold text-gray-600 underline">Limpar</button>
                    </div>
                </div>
                <x-input-error :messages="$errors->get('preferred_from')" />
                <x-input-error :messages="$errors->get('preferred_until')" />
            </fieldset>
            </section>

            <section x-ref="step3" :hidden="step !== 3" x-cloak aria-labelledby="passo-3">
                <span id="passo-3" tabindex="-1" class="sr-only">Passo 3 de 5</span>
            <fieldset class="space-y-4 min-w-0">
                <legend class="text-2xl font-black text-gray-900 leading-tight mb-1">Onde será a visita?</legend>
                @if ($areas)
                    <p class="text-sm text-gray-500 pb-2">Atendemos: {{ $areas }}.</p>
                @endif
                <x-address-chooser :value="$address" :lat="auth()->user()->latitude" :lng="auth()->user()->longitude" :reference="true" :save-checkbox="true"
                    :reverse-url="route('app.service_requests.address_from_point')" :input-class="$field" :label-class="$label"
                    gps-hint="Use a localização só se estiver no local do serviço agora." map-hint="Arraste o pino (ou toque no mapa) até o local do serviço." />
            </fieldset>
            </section>

            <section x-ref="step4" :hidden="step !== 4" x-cloak aria-labelledby="passo-4">
                <span id="passo-4" tabindex="-1" class="sr-only">Passo 4 de 5</span>
            <fieldset class="space-y-4">
                <legend class="text-2xl font-black text-gray-900 leading-tight mb-1">Seus dados de contato estão certos?</legend>
                <p class="text-sm text-gray-500 pb-2">A empresa usa estes dados para combinar a visita.</p>
                <div>
                    <label for="contact_name" class="{{ $label }}">Nome</label>
                    <input type="text" id="contact_name" name="contact_name" required maxlength="100" value="{{ old('contact_name', auth()->user()->name) }}" class="{{ $field }}" autocomplete="name">
                    <x-input-error :messages="$errors->get('contact_name')" class="mt-1" />
                </div>
                <div>
                    <label for="contact_phone" class="{{ $label }}">Telefone</label>
                    <input type="tel" id="contact_phone" name="contact_phone" required data-mask="phone" value="{{ old('contact_phone', auth()->user()->phone) }}" class="{{ $field }}" autocomplete="tel">
                    <x-input-error :messages="$errors->get('contact_phone')" class="mt-1" />
                </div>
            </fieldset>
            </section>

            <section x-ref="step5" :hidden="step !== 5" x-cloak aria-labelledby="passo-5">
                <span id="passo-5" tabindex="-1" class="sr-only">Passo 5 de 5</span>
                <h2 class="text-2xl font-black text-gray-900 leading-tight mb-1">Confira o pedido</h2>
                <p class="text-sm text-gray-500 mb-5">A empresa analisa e agenda a visita com você.</p>
                <dl class="bg-white rounded-3xl border border-gray-100 divide-y divide-gray-100">
                    <template x-for="row in summary" :key="row.step">
                        <div class="flex items-start justify-between gap-3 p-4">
                            <div class="min-w-0">
                                <dt class="text-xs font-bold text-gray-500" x-text="row.label"></dt>
                                <dd class="font-bold text-gray-900 break-words" x-text="row.value"></dd>
                                <dd x-show="row.extra" class="text-sm text-gray-500 break-words" x-text="row.extra"></dd>
                            </div>
                            <button type="button" @click="go(row.step)" class="shrink-0 min-h-[44px] px-2 text-sm font-bold text-gray-500 underline" :aria-label="'Alterar ' + row.label.toLowerCase()">Alterar</button>
                        </div>
                    </template>
                </dl>
            </section>

            {{-- Navegação do passo a passo: fixa no rodapé (acima da barra do app); o envio só acontece no último passo --}}
            <div class="fixed bottom-0 inset-x-0 mx-auto w-full max-w-3xl z-40 px-6 pt-6 pb-5 bg-gradient-to-t from-brand-light via-brand-light to-transparent">
                <p x-show="hint" x-cloak x-text="hint" class="text-sm font-bold text-red-600 mb-3 bg-brand-light" role="alert"></p>
                <button type="button" x-show="step < 5" @click="next()"
                        class="w-full bg-brand hover:bg-brand-dark text-white font-black tracking-wide py-4 rounded-full text-lg active:scale-[0.98] transition shadow-xl"
                        x-text="step === 2 && !preferred ? 'Continuar sem data' : 'Continuar'"></button>
                <button type="submit" x-show="step === 5" x-cloak class="w-full bg-brand hover:bg-brand-dark text-white font-black tracking-wide py-4 rounded-full text-lg active:scale-[0.98] transition shadow-xl">Solicitar visita técnica</button>
            </div>
        </form>
    </div>
    <x-mask-scripts />
    <script>

        // Passo a passo da solicitação: uma pergunta por tela; o formulário é um só e só é enviado no último passo
        function requestWizard(start) {
            const TOTAL = 5;
            return {
                step: start, hint: '', summary: [], preferred: false,
                init() {
                    window.wizardBack = () => { if (this.step > 1) { this.go(this.step - 1); return true; } return false; };
                    this.$watch('step', () => this.render());
                    this.render();
                },
                render() {
                    document.getElementById('wizard-progress-text').textContent = `Passo ${this.step} de ${TOTAL}`;
                    document.querySelectorAll('[data-wizard-bar]').forEach((bar) => {
                        bar.classList.toggle('bg-brand', Number(bar.dataset.wizardBar) <= this.step);
                        bar.classList.toggle('bg-gray-200', Number(bar.dataset.wizardBar) > this.step);
                    });
                    if (this.step === TOTAL) this.summary = this.collect();
                    window.dispatchEvent(new CustomEvent('wizard-step', { detail: this.step }));
                    this.$nextTick(() => {
                        this.$el.closest('main')?.scrollTo({ top: 0 });
                        document.getElementById('passo-' + this.step)?.focus();
                    });
                },
                go(step) { this.hint = ''; this.step = step; },
                // Só avança com os campos obrigatórios deste passo preenchidos (o navegador mostra o que falta)
                next() {
                    const fields = [...this.$refs['step' + this.step].querySelectorAll('input, select, textarea')];
                    const invalid = fields.find((field) => !field.disabled && !field.checkValidity());
                    if (invalid) {
                        this.hint = this.step === 1 ? 'Escolha a finalidade da visita.' : 'Preencha o que falta para continuar.';
                        this.$nextTick(() => invalid.reportValidity());
                        return;
                    }
                    this.go(this.step + 1);
                },
                value(name) { return (this.$el.querySelector(`[name="${name}"]`)?.value || '').trim(); },
                collect() {
                    const service = this.$el.querySelector('input[name=service_id]:checked')?.closest('label')?.querySelector('h3')?.textContent.trim() || '';
                    const from = this.value('preferred_from'), until = this.value('preferred_until');
                    const short = (date) => date.split('-').reverse().slice(0, 2).join('/');
                    const when = !from ? 'Sem preferência: a empresa combina com você' : (!until || until === from ? 'Dia ' + short(from) : 'Qualquer dia entre ' + short(from) + ' e ' + short(until));
                    const street = [this.value('street'), this.value('number'), this.value('complement')].filter(Boolean).join(', ');
                    const place = [this.value('district'), [this.value('city'), this.value('state')].filter(Boolean).join('/')].filter(Boolean).join(' · ');
                    return [
                        { step: 1, label: 'Finalidade', value: service, extra: this.value('description') },
                        { step: 2, label: 'Quando', value: when, extra: from ? 'Sujeito à confirmação da empresa' : '' },
                        { step: 3, label: 'Local', value: street, extra: place + (this.value('latitude') ? ' · ponto marcado no mapa' : '') },
                        { step: 4, label: 'Contato', value: this.value('contact_name'), extra: this.value('contact_phone') },
                    ];
                },
            };
        }
        // Dias disponíveis do serviço escolhido (agenda por dias). O cliente sugere um dia ou, se a empresa permitir, um período.
        // A escolha é opcional e só uma sugestão.
        function preferredSlot(url, old, allowRange) {
            return {
                state: 'idle', days: [],
                mode: allowRange && old.from && old.until && old.until !== old.from ? 'range' : 'day',
                from: old.from || '', until: old.until || '',
                dragging: false, dragged: false, startX: 0, startScroll: 0, atStart: true, atEnd: false,
                init() {
                    // Avisa o passo a passo se há dia escolhido (texto do botão Continuar)
                    this.$watch('from', (value) => window.dispatchEvent(new CustomEvent('preferred-day', { detail: !!value })));
                    if (this.from) this.$nextTick(() => window.dispatchEvent(new CustomEvent('preferred-day', { detail: true })));
                    const form = this.$el.closest('form');
                    form.addEventListener('change', (e) => { if (e.target.name === 'service_id') { this.clear(); this.load(e.target.value); } });
                    const checked = form.querySelector('input[name=service_id]:checked');
                    if (checked) this.load(checked.value);
                },
                async load(serviceId) {
                    this.state = 'loading';
                    try {
                        const response = await fetch(url + '?service_id=' + encodeURIComponent(serviceId), { headers: { Accept: 'application/json' } });
                        if (!response.ok) throw new Error();
                        const data = await response.json();
                        this.days = data.days || [];
                        this.state = this.days.length ? 'ready' : 'empty';
                        if (this.from && !this.days.some(d => d.date === this.from)) this.clear();
                        this.$nextTick(() => { this.$refs.strip.scrollLeft = 0; this.edges(); });
                    } catch (e) {
                        this.state = 'error';
                    }
                },
                setMode(mode) { this.mode = mode; this.clear(); },
                pickDay(day) {
                    if (this.mode === 'day') { this.from = day.date; this.until = ''; return; }
                    // Período: 1º toque = início; 2º toque depois dele = fim; outro toque recomeça
                    if (!this.from || this.until || day.date < this.from) { this.from = day.date; this.until = ''; }
                    else { this.until = day.date; }
                },
                isDayOn(day) { return day.date === this.from || day.date === this.until; },
                inRange(day) { return this.mode === 'range' && this.from && this.until && day.date > this.from && day.date < this.until; },
                clear() { this.from = ''; this.until = ''; },
                scroll(direction) {
                    const smooth = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    this.$refs.strip.scrollBy({ left: direction * this.$refs.strip.clientWidth * 0.8, behavior: smooth ? 'smooth' : 'auto' });
                },
                // Setas apagadas no começo e no fim da fila de dias
                edges() {
                    const strip = this.$refs.strip;
                    // Passo ainda escondido (sem largura): deixa avançar e recalcula quando aparecer
                    if (!strip.clientWidth) { this.atStart = true; this.atEnd = false; return; }
                    this.atStart = strip.scrollLeft <= 4;
                    this.atEnd = strip.scrollLeft + strip.clientWidth >= strip.scrollWidth - 4;
                },
                dragStart(e) { this.dragging = true; this.dragged = false; this.startX = e.pageX; this.startScroll = this.$refs.strip.scrollLeft; },
                dragMove(e) {
                    if (!this.dragging) return;
                    const delta = e.pageX - this.startX;
                    if (Math.abs(delta) > 5) this.dragged = true;
                    this.$refs.strip.scrollLeft = this.startScroll - delta;
                },
                dragEnd() { this.dragging = false; setTimeout(() => this.dragged = false, 0); },
                short(date) { const [y, m, d] = date.split('-'); return d + '/' + m; },
                label() {
                    if (!this.from) return '';
                    return !this.until || this.until === this.from ? 'dia ' + this.short(this.from) : 'qualquer dia entre ' + this.short(this.from) + ' e ' + this.short(this.until);
                },
            };
        }
    </script>
</x-client-layout>
