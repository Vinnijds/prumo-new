<x-client-layout showBottomNav="true">
    @php
        $RS = \App\Enums\ServiceRequestStatus::class;
        $status = $serviceRequest->status;
        // Conclusão sinalizada pelo profissional e ainda não confirmada pelo admin: o cliente continua vendo
        // o andamento anterior (a visita como em andamento), nunca "Concluída"
        $awaiting = $serviceRequest->awaitingConfirmation();
        $customerStatus = $serviceRequest->customerStatus();
        $next = $serviceRequest->visits->first(fn ($v) => $v->status->isActive())
            ?? ($awaiting ? $serviceRequest->visits->last(fn ($v) => $v->status === \App\Enums\VisitStatus::Completed) : null);
        $serviceVisitIds = $serviceRequest->visits->filter(fn ($v) => $v->kind === \App\Enums\VisitKind::Service)->pluck('id')->all();
        $location = $serviceRequest->location;
        // Linha do tempo para o cliente: só os marcos, sem dados internos de quem fez cada ação
        $milestones = $serviceRequest->events->reverse()->filter(fn ($e) => in_array($e->type, ['requested', 'accepted', 'rejected', 'cancelled', 'completed', 'visit_scheduled', 'visit_rescheduled', 'visit_started', 'visit_arrived', 'visit_completed', 'visit_cancelled', 'visit_no_show'], true)
            // a conclusão da visita de execução só aparece depois que o admin confirma a conclusão
            && !($e->type === 'visit_completed' && in_array($e->visit_id, $serviceVisitIds, true) && $status !== $RS::Completed));
    @endphp

    <div class="px-6 pt-8 pb-24 min-h-screen bg-brand-light" x-data="{ cancelOpen: {{ $errors->has('cancel') ? 'true' : 'false' }} }">
        <div class="flex items-center gap-4 mb-8">
            <a href="{{ route('app.service_requests.index') }}" class="w-10 h-10 bg-white rounded-full flex items-center justify-center shadow-sm text-gray-900" aria-label="Voltar para as solicitações">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
            </a>
            <div class="min-w-0">
                <p class="text-xs font-bold text-gray-500">Solicitação #{{ $serviceRequest->id }}</p>
                <h1 class="text-2xl font-black text-gray-900 truncate">{{ $serviceRequest->service->name }}</h1>
                <p class="text-sm font-bold text-gray-500">Visita técnica</p>
            </div>
        </div>

        @if ($errors->has('cancel'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl mb-6 font-bold text-sm" role="alert">{{ $errors->first('cancel') }}</div>
        @endif

        {{-- Situação e próxima visita --}}
        @php
            $stageIndex = match ($customerStatus) {
                $RS::Pending => 0,
                $RS::Accepted => 1,
                $RS::Scheduled => 2,
                $RS::Completed => 3,
                default => null,
            };
        @endphp
        <div class="bg-white rounded-3xl p-6 shadow-[0_12px_36px_-14px_rgba(0,0,0,0.1)] border border-gray-100 relative overflow-hidden mb-6">
            <div class="absolute -right-10 -top-10 w-36 h-36 bg-brand/10 rounded-full mix-blend-multiply opacity-60" aria-hidden="true"></div>
            <div class="relative z-10">
                <span class="inline-block text-xs font-bold px-3 py-1 rounded-full {{ $customerStatus->badgeClasses() }}">{{ $customerStatus->label() }}</span>

                @if ($stageIndex !== null)
                    <ol class="grid grid-cols-4 gap-2 mt-5 mb-2" aria-label="Etapas do atendimento">
                        @foreach (['Enviada', 'Aceita', 'Agendada', 'Concluída'] as $idx => $stageLabel)
                            <li class="flex flex-col gap-1.5">
                                <span class="h-1.5 rounded-full transition-colors {{ $idx <= $stageIndex ? 'bg-brand' : 'bg-gray-200' }}" aria-hidden="true"></span>
                                <span class="text-[11px] font-bold {{ $idx <= $stageIndex ? 'text-gray-900' : 'text-gray-400' }}">{{ $stageLabel }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if ($next)
                    <p class="text-sm font-bold text-brand mt-5 mb-1">{{ $next->kind->label() }} · {{ $next->starts_at->translatedFormat('l') }}</p>
                    <p class="text-3xl font-black text-gray-900">{{ $next->starts_at->format('d/m') }}</p>
                    <p class="text-sm font-bold text-gray-500">{{ $next->spansDays() ? 'até ' . $next->ends_at->translatedFormat('l, d/m') : 'serviço de um dia' }}</p>
                    <hr class="border-gray-100 my-4">
                    <p class="flex items-center gap-2 text-sm text-gray-500 font-medium">Responsável: <x-avatar :user="$next->professional" size="w-7 h-7 text-[11px]" /> <span class="font-bold text-gray-900">{{ $next->professional->name }}</span></p>
                @elseif ($status === $RS::Pending)
                    <p class="text-gray-600 mt-4">A empresa ainda vai analisar o seu pedido. A data da visita aparece aqui assim que for agendada.</p>
                    @if ($preference = $serviceRequest->preferenceLabel())
                        <p class="text-sm text-gray-600 mt-3">Sua preferência: <span class="font-bold text-gray-900">{{ $preference }}</span>, ainda sujeita à confirmação da empresa.</p>
                    @endif
                @elseif ($status === $RS::Accepted)
                    <p class="text-gray-600 mt-4">Pedido aceito! A empresa vai entrar em contato para combinar a visita.</p>
                @elseif ($status === $RS::Rejected)
                    <p class="text-gray-600 mt-4">A empresa não pôde atender este pedido.@if ($serviceRequest->rejection_reason) <span class="font-bold text-gray-900">Motivo:</span> {{ $serviceRequest->rejection_reason }}@endif</p>
                @elseif ($status === $RS::Completed)
                    <p class="text-gray-600 mt-4">Serviço concluído. Obrigado pela confiança!</p>
                @elseif ($status === $RS::Cancelled)
                    <p class="text-gray-600 mt-4">Esta solicitação foi cancelada.</p>
                @endif
            </div>
        </div>

        {{-- Local e contato --}}
        <div class="bg-white rounded-3xl p-5 shadow-sm border border-gray-100 mb-6">
            <h2 class="text-xs font-bold text-gray-400 mb-3">Local</h2>
            <p class="font-bold text-gray-900">{{ $location->street_line }}</p>
            <p class="text-sm text-gray-500">{{ $location->city_line }}</p>
            @if ($location->reference)
                <p class="text-sm text-gray-500 mt-1">Referência: {{ $location->reference }}</p>
            @endif

            <h2 class="text-xs font-bold text-gray-400 mt-5 mb-3">Contato</h2>
            <p class="font-bold text-gray-900">{{ $serviceRequest->contact_name }}</p>
            <p class="text-sm text-gray-500">{{ \App\Support\Phone::format($serviceRequest->contact_phone) }}</p>

            @if ($serviceRequest->description)
                <h2 class="text-xs font-bold text-gray-400 mt-5 mb-3">Detalhes</h2>
                <p class="text-sm text-gray-700 whitespace-pre-line">{{ $serviceRequest->description }}</p>
            @endif
        </div>

        {{-- Atualizações publicadas pela empresa para o cliente --}}
        <div class="mb-6">
            @include('partials.messages', [
                'attachmentRoute' => 'app.service_requests.attachment',
                'id' => 'atualizacoes', 'title' => 'Atualizações da empresa', 'visibility' => 'customer',
                'hint' => 'Novidades sobre o seu serviço, publicadas pela empresa e pela equipe. As fotos ficam disponíveis até ' . \App\Models\ServiceRequestAttachment::KEEP_DAYS . ' dias depois de o serviço ser concluído.',
                'messages' => $serviceRequest->customerUpdates, 'action' => null, 'placeholder' => '',
                'empty' => 'Nenhuma atualização ainda. Quando a equipe publicar uma novidade, ela aparece aqui.',
            ])
        </div>

        {{-- Andamento --}}
        <h2 class="text-sm font-bold text-gray-500 mb-3">Andamento</h2>
        <div class="bg-white rounded-3xl p-5 shadow-sm border border-gray-100 mb-6">
            <ol class="relative border-l-2 border-gray-100 ml-1.5 space-y-5">
                @foreach ($milestones as $event)
                    <li class="pl-5 relative">
                        <span class="absolute -left-[7px] top-1 w-3 h-3 rounded-full {{ $loop->last ? 'bg-brand' : 'bg-gray-300' }}" aria-hidden="true"></span>
                        <p class="text-sm font-bold text-gray-900">{{ $event->label }}</p>
                        <p class="text-xs font-bold text-gray-400">{{ $event->created_at->format('d/m/Y \à\s H:i') }}</p>
                        @if ($event->note && in_array($event->type, ['rejected', 'cancelled', 'visit_cancelled'], true))
                            <p class="text-sm text-gray-600 mt-1">{{ $event->note }}</p>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>

        @if ($serviceRequest->cancellableByCustomer())
            <button type="button" @click="cancelOpen = true" class="w-full py-4 rounded-full bg-red-50 hover:bg-red-100 text-red-600 font-bold active:scale-[0.98] transition">Cancelar solicitação</button>

            {{-- Confirmação (mesmo padrão do cancelamento de agendamento) --}}
            <div x-show="cancelOpen" x-cloak x-transition.opacity class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center" role="dialog" aria-modal="true" aria-labelledby="cancel-title" @keydown.escape.window="cancelOpen = false">
                <div class="absolute inset-0 bg-black/50 backdrop-blur-sm" @click="cancelOpen = false"></div>
                <form method="POST" action="{{ route('app.service_requests.cancel', $serviceRequest) }}" class="relative bg-white w-full max-w-md rounded-t-[2rem] sm:rounded-3xl p-6 space-y-4 shadow-2xl">
                    @csrf
                    <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    </div>
                    <div>
                        <h2 id="cancel-title" class="text-xl font-black text-gray-900">Cancelar solicitação?</h2>
                        <p class="text-sm text-gray-500 mt-1">Visitas já agendadas também serão canceladas.</p>
                    </div>
                    <textarea name="reason" rows="2" maxlength="500" placeholder="Conte o motivo (opcional)" class="w-full px-4 py-3 bg-gray-50 border-0 rounded-2xl text-sm font-medium focus:ring-2 focus:ring-brand" aria-label="Motivo do cancelamento"></textarea>
                    <div class="flex gap-3">
                        <button type="button" @click="cancelOpen = false" class="flex-1 py-3.5 rounded-full font-bold text-gray-700 bg-gray-100 hover:bg-gray-200">Voltar</button>
                        <button type="submit" class="flex-1 py-3.5 rounded-full font-bold text-white bg-red-600 hover:bg-red-700 shadow-sm">Cancelar</button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-client-layout>
