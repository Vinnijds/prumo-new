<x-client-layout showBottomNav="true">
    @php
        $VS = \App\Enums\VisitStatus::class;
        $request = $visit->serviceRequest;
        $location = $request->location;
    @endphp

    <div class="px-5 pt-8 pb-28">
        <div class="flex items-center gap-4 mb-6">
            <a href="{{ route('app.visits.index') }}" class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-sm text-gray-900" aria-label="Voltar para a agenda">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <p class="text-xs font-bold text-gray-500">Visita #{{ $visit->id }}</p>
        </div>

        @if ($errors->has('visit'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl mb-4 font-bold text-sm" role="alert">{{ $errors->first('visit') }}</div>
        @endif

        <span class="text-xs font-bold px-3 py-1 rounded-full {{ $visit->status->badgeClasses() }}">{{ $visit->status->label() }}</span>
        <h1 class="text-2xl font-black text-gray-900 mt-3">{{ $request->service->name }}</h1>
        <p class="text-gray-600">{{ $visit->kind->label() }}</p>
        <p class="text-lg font-black text-gray-900 mt-3">{{ $visit->period_label }}</p>
        <p class="text-sm font-bold text-gray-500">{{ $visit->duration_label }} previstos</p>

        @if ($visit->status === $VS::Completed && $visit->kind === \App\Enums\VisitKind::Service && $request->status !== \App\Enums\ServiceRequestStatus::Completed)
            <p class="mt-3 text-sm font-bold text-amber-800 bg-amber-50 rounded-xl px-3 py-2">Conclusão enviada. A empresa vai conferir fotos e anotações antes de mostrar "Concluído" ao cliente.</p>
        @endif

        @if ($visit->status === $VS::Scheduled)
            <a href="{{ route('app.installer_schedule.create', [$request, 'visita' => $visit->id]) }}" class="mt-4 block text-center min-h-[44px] py-3 rounded-2xl bg-white border border-gray-200 font-bold text-gray-900">Mudar o dia da visita</a>
        @endif

        @if ($visit->status->isActive())
            {{-- Previsão de conclusão: o instalador ajusta e a agenda muda na hora --}}
            <form method="POST" action="{{ route('app.visits.forecast', $visit) }}" class="mt-4 bg-white rounded-3xl p-5 border border-gray-100 shadow-sm">
                @csrf
                <label for="ends_on" class="block text-sm font-bold text-gray-700">Previsão de conclusão</label>
                <p id="ends_on_hint" class="text-xs text-gray-500 mb-2">Mudou o prazo? Ajuste aqui: a agenda e a disponibilidade são atualizadas na hora.</p>
                <div class="flex gap-2">
                    <input type="date" id="ends_on" name="ends_on" required aria-describedby="ends_on_hint" min="{{ $visit->starts_at->toDateString() }}" value="{{ old('ends_on', $visit->ends_at->toDateString()) }}" class="flex-1 min-h-[44px] rounded-xl border-gray-300 text-sm">
                    <button class="min-h-[44px] px-4 rounded-xl bg-gray-900 text-white font-bold text-sm">Salvar previsão</button>
                </div>
                <x-input-error :messages="$errors->get('ends_on')" class="mt-1" />
            </form>
        @endif

        <section class="mt-6 bg-white rounded-3xl p-5 border border-gray-100 shadow-sm">
            <h2 class="text-xs font-bold text-gray-400">Endereço</h2>
            <p class="font-bold text-gray-900 mt-2">{{ $location->street_line }}</p>
            <p class="text-gray-600 text-sm">{{ $location->city_line }}</p>
            @if ($location->reference)
                <p class="text-gray-600 text-sm mt-1">Referência: {{ $location->reference }}</p>
            @endif
            <a href="{{ $location->maps_url }}" target="_blank" rel="noopener" class="mt-4 flex items-center justify-center gap-2 py-3.5 rounded-full bg-brand hover:bg-brand-dark text-white font-bold shadow-sm transition">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Abrir no mapa
            </a>
        </section>

        <section class="mt-4 bg-white rounded-3xl p-5 border border-gray-100 shadow-sm">
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400">Cliente</h2>
            <p class="font-bold text-gray-900 mt-2">{{ $request->contact_name }}</p>
            <div class="flex flex-wrap items-center justify-between gap-2 mt-1.5">
                <p class="text-gray-600 text-sm">Telefone: <span class="font-bold text-gray-900 select-all">{{ \App\Support\Phone::format($request->contact_phone) }}</span></p>
                @if ($phoneDigits = preg_replace('/\D/', '', (string) $request->contact_phone))
                    <a href="tel:{{ $phoneDigits }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-gray-100 hover:bg-gray-200 text-xs font-bold text-gray-900 transition">
                        <svg class="w-3.5 h-3.5 text-brand" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                        Ligar
                    </a>
                @endif
            </div>
            @if ($request->description)
                <p class="text-gray-700 text-sm mt-3 whitespace-pre-line">{{ $request->description }}</p>
            @endif
            @if ($visit->notes)
                <p class="text-sm mt-3"><span class="font-bold text-gray-900">Observações da empresa:</span> <span class="text-gray-700">{{ $visit->notes }}</span></p>
            @endif
        </section>

        <div class="mt-4 space-y-4">
            @include('partials.messages', [
                'attachmentRoute' => 'app.team_attachments.show',
                'id' => 'anotacoes', 'title' => 'Anotações com a empresa', 'visibility' => 'internal',
                'hint' => 'Dúvidas, riscos, sugestão de valor ou pedido de informação. O cliente não vê.',
                'messages' => $request->internalNotes,
                'action' => route('app.team_messages.store', $request),
                'placeholder' => 'Ex: telhado com telhas quebradas, precisa de escada maior.',
                'empty' => 'Nenhuma anotação ainda.',
            ])
            @include('partials.messages', [
                'attachmentRoute' => 'app.team_attachments.show',
                'id' => 'atualizacoes', 'title' => 'Atualizações para o cliente', 'visibility' => 'customer',
                'hint' => 'O cliente vê estas mensagens no app, com o seu nome e a data.',
                'messages' => $request->customerUpdates,
                'action' => route('app.team_messages.store', $request),
                'placeholder' => 'Ex: estou a caminho, chego em 30 minutos.',
                'empty' => 'Nenhuma atualização publicada.',
            ])
        </div>

        @if ($visit->status === $VS::Scheduled)
            <form method="POST" action="{{ route('app.visits.start', $visit) }}" class="mt-6">
                @csrf
                <button class="w-full py-4 rounded-full bg-brand hover:bg-brand-dark text-white font-black text-lg shadow-md">Estou a caminho</button>
            </form>
            <details class="mt-4">
                <summary class="cursor-pointer text-sm font-bold text-gray-600 text-center">Cliente não estava no local</summary>
                <form method="POST" action="{{ route('app.visits.no_show', $visit) }}" class="mt-3 space-y-3">
                    @csrf
                    <textarea name="notes" rows="2" maxlength="1000" placeholder="O que aconteceu? (opcional)" class="w-full rounded-2xl border-gray-300 text-sm" aria-label="Observações"></textarea>
                    <button class="w-full py-3 rounded-full bg-gray-200 hover:bg-gray-300 text-gray-900 font-bold text-sm">Registrar cliente ausente</button>
                </form>
            </details>
        @elseif ($visit->status === $VS::InProgress)
            @unless ($visit->arrived_at)
                <form method="POST" action="{{ route('app.visits.arrive', $visit) }}" class="mt-6">
                    @csrf
                    <button class="w-full py-4 rounded-full bg-brand hover:bg-brand-dark text-white font-black text-lg shadow-md">Cheguei, começar o serviço</button>
                    <p class="text-xs text-gray-500 text-center mt-1.5">O cliente vê "A caminho" até você avisar que chegou.</p>
                </form>
            @endunless
            <form method="POST" action="{{ route('app.visits.complete', $visit) }}" class="mt-6 space-y-3">
                @csrf
                <label for="notes" class="block text-sm font-bold text-gray-700">Observações da visita <span class="font-normal text-gray-500">(opcional)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="1000" class="w-full rounded-2xl border-gray-300 text-sm">{{ old('notes') }}</textarea>
                <button class="w-full py-4 rounded-full bg-green-600 hover:bg-green-700 text-white font-black text-lg shadow-md">Sinalizar conclusão</button>
                <p class="text-xs text-gray-500 text-center">A empresa confere fotos e anotações e confirma a conclusão para o cliente.</p>
            </form>
        @endif
    </div>
</x-client-layout>
