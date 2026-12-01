<x-app-layout>
    <x-slot name="header">Solicitação #{{ $serviceRequest->id }}</x-slot>
    <x-slot name="showBack">true</x-slot>

    @php
        $RS = \App\Enums\ServiceRequestStatus::class;
        $VS = \App\Enums\VisitStatus::class;
        $status = $serviceRequest->status;
        $input = 'w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand text-sm';
        $hasCompletedVisit = $serviceRequest->visits->contains(fn ($v) => $v->status === $VS::Completed);
        $awaiting = $serviceRequest->awaitingConfirmation();
        $pendingInterests = $serviceRequest->interests->where('status', \App\Models\ServiceRequestInterest::PENDING);
    @endphp

    @if ($awaiting)
        <div class="mb-6 bg-amber-50 border border-amber-200/80 text-amber-900 rounded-3xl px-5 py-4 text-sm" role="status">
            <strong>Conclusão aguardando conferência.</strong> O instalador sinalizou que terminou. Confira as fotos e anotações e confirme em Ações. Até lá o cliente continua vendo o andamento anterior.
        </div>
    @endif
    @if ($errors->hasAny(['action', 'visit']))
        <div class="mb-6 bg-red-50 border border-red-200/80 text-red-700 rounded-3xl px-5 py-4 text-sm font-bold" role="alert">
            {{ $errors->first('action') ?: $errors->first('visit') }}
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="xl:col-span-2 space-y-6">
            {{-- Resumo --}}
            <section class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-black text-gray-900">{{ $serviceRequest->service->name }}</h2>
                        <p class="text-sm text-gray-500 mt-1">Recebida em {{ $serviceRequest->created_at->format('d/m/Y \à\s H:i') }}</p>
                    </div>
                    <div class="text-right">
                        <span class="text-sm font-bold px-3 py-1 rounded-full {{ $status->badgeClasses() }}">{{ $status->label() }}</span>
                        <p class="text-xs text-gray-500 mt-2">O cliente vê: <strong>{{ $serviceRequest->customerStatus()->label() }}</strong></p>
                    </div>
                </div>

                @if ($serviceRequest->description)
                    <p class="mt-4 text-gray-700 whitespace-pre-line">{{ $serviceRequest->description }}</p>
                @endif
                @if ($preference = $serviceRequest->preferenceLabel())
                    <p class="mt-4 text-sm text-gray-700"><strong>Preferência do cliente:</strong> {{ $preference }} <span class="text-gray-500">(não reservado; confirme ao agendar)</span></p>
                @endif
                @if ($status === $RS::Rejected && $serviceRequest->rejection_reason)
                    <p class="mt-4 text-sm text-red-700"><strong>Motivo da recusa:</strong> {{ $serviceRequest->rejection_reason }}</p>
                @endif
                @if ($status === $RS::Cancelled && $serviceRequest->cancellation_reason)
                    <p class="mt-4 text-sm text-red-700"><strong>Motivo do cancelamento:</strong> {{ $serviceRequest->cancellation_reason }}</p>
                @endif

                <dl class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                    <div>
                        <dt class="text-xs font-bold text-gray-500">Cliente</dt>
                        <dd class="mt-1 text-gray-900">{{ $serviceRequest->customer->name }}</dd>
                        <dd class="text-gray-600">Contato: {{ $serviceRequest->contact_name }} · {{ \App\Support\Phone::format($serviceRequest->contact_phone) }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-bold text-gray-500">Local do serviço</dt>
                        <dd class="mt-1 text-gray-900">{{ $serviceRequest->location->street_line }}</dd>
                        <dd class="text-gray-600">{{ $serviceRequest->location->city_line }}</dd>
                        @if ($serviceRequest->location->reference)
                            <dd class="text-gray-600">Referência: {{ $serviceRequest->location->reference }}</dd>
                        @endif
                        <dd class="mt-1"><a href="{{ $serviceRequest->location->maps_url }}" target="_blank" rel="noopener" class="font-bold text-brand hover:underline">Abrir no mapa</a></dd>
                    </div>
                </dl>
            </section>

            {{-- Visitas --}}
            <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-black text-gray-900 mb-4">Visitas</h2>

                @forelse ($serviceRequest->visits as $visit)
                    <article class="border border-gray-100 rounded-2xl p-4 mb-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-gray-900">{{ $visit->kind->label() }} · {{ $visit->period_label }}</p>
                                <p class="text-xs text-gray-500">{{ $visit->duration_label }}</p>
                                <p class="flex items-center gap-2 text-sm text-gray-600">Instalador: <x-avatar :user="$visit->professional" size="w-6 h-6 text-[10px]" /> {{ $visit->professional->name }}</p>
                                @if ($visit->notes)
                                    <p class="text-sm text-gray-600 mt-1">Observações: {{ $visit->notes }}</p>
                                @endif
                                @if ($visit->cancellation_reason)
                                    <p class="text-sm text-red-700 mt-1">Motivo: {{ $visit->cancellation_reason }}</p>
                                @endif
                            </div>
                            <span class="text-xs font-bold px-2 py-1 rounded-full {{ $visit->status->badgeClasses() }}">{{ $visit->status->label() }}</span>
                        </div>

                        @if ($visit->status === $VS::Scheduled)
                            <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-3">
                                <details class="md:col-span-3">
                                    <summary class="cursor-pointer text-sm font-bold text-red-600">Cancelar visita</summary>
                                    <form method="POST" action="{{ route('admin.visits.cancel', $visit) }}" class="mt-3 flex flex-col sm:flex-row gap-3">
                                        @csrf
                                        <input type="text" name="reason" required maxlength="1000" placeholder="Motivo (o cliente verá no acompanhamento)" class="{{ $input }}" aria-label="Motivo do cancelamento">
                                        <button class="px-4 py-2.5 rounded-xl bg-red-600 text-white font-bold text-sm shrink-0">Cancelar visita</button>
                                    </form>
                                </details>
                            </div>
                        @endif

                        @if ($visit->status->isActive())
                            <form method="POST" action="{{ route('admin.visits.status', $visit) }}" class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                                @csrf
                                <span class="text-gray-500">Registrar:</span>
                                @if ($visit->status === $VS::Scheduled)
                                    <button name="status" value="in_progress" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 font-bold">A caminho</button>
                                    <button name="status" value="no_show" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 font-bold">Cliente ausente</button>
                                @endif
                                @if ($visit->status === $VS::InProgress && !$visit->arrived_at)
                                    <button name="status" value="arrived" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 font-bold">Chegou ao local</button>
                                @endif
                                <button name="status" value="completed" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 font-bold" @disabled($visit->status === $VS::Scheduled) title="{{ $visit->status === $VS::Scheduled ? 'Inicie a visita antes de concluir' : 'A conclusão da solicitação é confirmada à parte, em Ações' }}">Terminada</button>
                            </form>
                        @endif
                    </article>
                @empty
                    <p class="text-sm text-gray-500 mb-4">Nenhuma visita agendada ainda.</p>
                @endforelse

                {{-- Liberação: o admin escolhe entre os que pediram; quem marca o dia é o profissional --}}
                @php($released = $serviceRequest->interests->firstWhere('status', \App\Models\ServiceRequestInterest::ASSIGNED))
                @if (!$status->isClosed())
                    <div class="mt-2 rounded-2xl bg-brand/10 px-4 py-3">
                        <p class="text-sm font-black text-gray-900">Instalador</p>
                        @if ($released)
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-sm">
                                <span>Liberada para <strong>{{ $released->professional->name }}</strong>{{ $serviceRequest->visits->contains(fn ($v) => $v->status->isActive()) ? '' : ' · aguardando ele escolher o dia' }}</span>
                                @unless ($serviceRequest->visits->contains(fn ($v) => $v->status->isActive()))
                                    <form method="POST" action="{{ route('admin.service_requests.revoke_release', $serviceRequest) }}">
                                        @csrf
                                        <button class="font-bold text-red-600 underline">Retirar liberação</button>
                                    </form>
                                @endunless
                            </div>
                        @elseif ($pendingInterests->isNotEmpty())
                            <ul class="mt-2 space-y-2 text-sm">
                                @foreach ($pendingInterests as $interest)
                                    <li class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2"><x-avatar :user="$interest->professional" size="w-7 h-7 text-[11px]" /> {{ $interest->professional->name }} <span class="text-gray-500">pediu em {{ $interest->created_at->format('d/m') }}</span></span>
                                        <form method="POST" action="{{ route('admin.service_requests.release', [$serviceRequest, $interest]) }}">
                                            @csrf
                                            <button class="px-3 py-1.5 rounded-lg bg-brand text-white font-bold">Liberar para {{ $interest->professional->name }}</button>
                                        </form>
                                    </li>
                                @endforeach
                            </ul>
                            <p class="text-xs text-gray-500 mt-2">Liberar aceita a solicitação (se ainda pendente). O instalador liberado escolhe o dia da visita.</p>
                        @else
                            <p class="text-sm text-gray-600 mt-1">Nenhum instalador pediu esta solicitação ainda. Ela aparece para eles em "Serviços sem profissional".</p>
                        @endif
                    </div>
                @endif
            </section>
        </div>

        <div class="space-y-6">
            {{-- Decisões --}}
            @if (!$status->isClosed())
                <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 space-y-4">
                    <h2 class="text-lg font-black text-gray-900">Ações</h2>

                    @if ($status === $RS::Pending)
                        <form method="POST" action="{{ route('admin.service_requests.accept', $serviceRequest) }}">
                            @csrf
                            <button class="w-full px-4 py-2.5 rounded-xl bg-brand text-white font-bold">Aceitar solicitação</button>
                        </form>
                        <details>
                            <summary class="cursor-pointer text-sm font-bold text-red-600">Recusar</summary>
                            <form method="POST" action="{{ route('admin.service_requests.reject', $serviceRequest) }}" class="mt-3 space-y-2">
                                @csrf
                                <textarea name="reason" required maxlength="1000" rows="3" placeholder="Motivo (o cliente verá no acompanhamento)" class="{{ $input }}" aria-label="Motivo da recusa"></textarea>
                                <x-input-error :messages="$errors->get('reason')" />
                                <button class="w-full px-4 py-2.5 rounded-xl bg-red-600 text-white font-bold text-sm">Recusar solicitação</button>
                            </form>
                        </details>
                    @endif

                    @if ($awaiting || ($status === $RS::Accepted && $hasCompletedVisit))
                        <form method="POST" action="{{ route('admin.service_requests.complete', $serviceRequest) }}">
                            @csrf
                            <button class="w-full px-4 py-2.5 rounded-xl {{ $awaiting ? 'bg-brand' : 'bg-gray-900' }} text-white font-bold text-sm">{{ $awaiting ? 'Confirmar conclusão' : 'Encerrar como concluída' }}</button>
                            @if ($awaiting)
                                <p class="text-xs text-gray-500 mt-1">Depois disso o cliente vê "Concluída".</p>
                            @endif
                        </form>
                    @endif

                    @if ($status !== $RS::Pending)
                        <details>
                            <summary class="cursor-pointer text-sm font-bold text-red-600">Cancelar solicitação</summary>
                            <form method="POST" action="{{ route('admin.service_requests.cancel', $serviceRequest) }}" class="mt-3 space-y-2">
                                @csrf
                                <textarea name="reason" required maxlength="1000" rows="3" placeholder="Motivo (visitas agendadas também serão canceladas)" class="{{ $input }}" aria-label="Motivo do cancelamento"></textarea>
                                <button class="w-full px-4 py-2.5 rounded-xl bg-red-600 text-white font-bold text-sm">Cancelar solicitação</button>
                            </form>
                        </details>
                    @endif
                </section>
            @endif

            @include('partials.messages', [
                'attachmentRoute' => 'admin.attachments.show',
                'id' => 'anotacoes', 'title' => 'Anotações internas', 'visibility' => 'internal',
                'hint' => 'Só a empresa e os profissionais desta solicitação veem. O cliente nunca vê.',
                'messages' => $serviceRequest->internalNotes,
                'action' => route('admin.service_requests.messages.store', $serviceRequest),
                'placeholder' => 'Dúvidas, riscos no local, valores, combinados com a equipe…',
                'empty' => 'Nenhuma anotação ainda.',
            ])

            @include('partials.messages', [
                'attachmentRoute' => 'admin.attachments.show',
                'id' => 'atualizacoes', 'title' => 'Atualizações para o cliente', 'visibility' => 'customer',
                'hint' => 'O cliente vê estas mensagens no app, com o seu nome e a data.',
                'messages' => $serviceRequest->customerUpdates,
                'action' => route('admin.service_requests.messages.store', $serviceRequest),
                'placeholder' => 'Ex: material separado, a equipe chega às 9h.',
                'empty' => 'Nenhuma atualização publicada.',
            ])

            {{-- Histórico --}}
            <section class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6">
                <h2 class="text-lg font-black text-gray-900 mb-4">Histórico</h2>
                <ol class="relative border-l-2 border-gray-100 ml-1.5 space-y-4">
                    @foreach ($serviceRequest->events as $event)
                        <li class="text-sm pl-5 relative">
                            <span class="absolute -left-[7px] top-1.5 w-3 h-3 rounded-full {{ $loop->first ? 'bg-brand ring-4 ring-brand/15' : 'bg-gray-300' }}" aria-hidden="true"></span>
                            <p class="font-bold text-gray-900">{{ $event->label }}</p>
                            <p class="text-xs text-gray-500">{{ $event->created_at->format('d/m/Y H:i') }}{{ $event->actor ? ' · ' . $event->actor->name : '' }}</p>
                            @if ($event->type === 'visit_rescheduled' && isset($event->details['from']['starts_at']))
                                <p class="text-gray-600 mt-0.5">De {{ \Carbon\Carbon::parse($event->details['from']['starts_at'])->format('d/m') }} para {{ \Carbon\Carbon::parse($event->details['to']['starts_at'])->format('d/m') }}</p>
                            @endif
                            @if ($event->note)
                                <p class="text-gray-600 mt-0.5">{{ $event->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-app-layout>
