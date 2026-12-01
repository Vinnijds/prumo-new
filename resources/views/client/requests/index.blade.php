<x-client-layout showBottomNav="true">
    <div x-data="{ filter: 'all' }" class="px-6 pt-10 pb-24 min-h-screen bg-brand-light">
        <div class="flex items-center justify-between gap-4 mb-7">
            <h1 class="text-3xl font-black text-gray-900 leading-tight">Minhas solicitações</h1>
            <a href="{{ route('app.service_requests.create') }}" class="shrink-0 inline-flex items-center gap-1.5 bg-brand hover:bg-brand-dark text-white text-sm font-bold py-2.5 px-5 rounded-full shadow-sm transition">+ Nova</a>
        </div>

        @if ($open->isEmpty() && $closed->isEmpty())
            <x-empty-state title="Nenhuma solicitação ainda" description="Peça uma visita técnica e acompanhe cada etapa por aqui.">
                <a href="{{ route('app.service_requests.create') }}" class="inline-flex items-center bg-brand hover:bg-brand-dark text-white font-bold py-3 px-6 rounded-full text-sm shadow-sm">Solicitar visita</a>
            </x-empty-state>
        @endif

        @if ($open->isNotEmpty() && $closed->isNotEmpty())
            @php($counts = ['all' => $open->count() + $closed->count(), 'open' => $open->count(), 'closed' => $closed->count()])
            <div class="request-filters" x-cloak role="group" aria-label="Filtrar solicitações">
                @foreach (['all' => 'Todas', 'open' => 'Em andamento', 'closed' => 'Encerradas'] as $key => $label)
                    <button type="button" @click="filter = '{{ $key }}'" :aria-pressed="filter === '{{ $key }}'">
                        <span>{{ $label }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[11px] bg-black/5 tabular-nums">{{ $counts[$key] }}</span>
                    </button>
                @endforeach
            </div>
        @endif
        @if ($open->isNotEmpty())
            <section x-show="filter !== 'closed'" x-transition.opacity.duration.150ms>
                <h2 class="text-sm font-bold text-gray-500 mb-3">Em andamento</h2>
                <div class="request-grid mb-8">
                    @foreach ($open as $item)
                        @include('client.partials.request-card', ['item' => $item])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($closed->isNotEmpty())
            <section x-show="filter !== 'open'" x-transition.opacity.duration.150ms>
                <h2 class="text-sm font-bold text-gray-500 mb-3">Encerradas</h2>
                <div class="request-grid">
                    @foreach ($closed as $item)
                        @include('client.partials.request-card', ['item' => $item])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-client-layout>
