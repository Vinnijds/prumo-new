<x-client-layout showBottomNav="true">
    <div x-data="{ filter: 'all' }" class="px-6 pt-12 pb-24 min-h-screen bg-brand-light">
        <div class="flex items-end justify-between mb-8">
            <h1 class="text-3xl font-black text-gray-900 leading-tight">Minhas solicitações</h1>
            <a href="{{ route('app.service_requests.create') }}" class="bg-black text-white text-sm font-bold py-2.5 px-4 rounded-xl active:scale-[0.98] transition">+ Nova</a>
        </div>

        @if ($open->isEmpty() && $closed->isEmpty())
            <div class="bg-white rounded-3xl p-8 shadow-sm text-center border-dashed border-2 border-gray-200">
                <div class="w-16 h-16 bg-gray-50 rounded-full flex items-center justify-center mx-auto mb-4 text-gray-400">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                </div>
                <h3 class="font-bold text-gray-900 mb-1">Nenhuma solicitação ainda</h3>
                <p class="text-sm text-gray-500 mb-5">Peça uma visita e acompanhe tudo por aqui.</p>
                <a href="{{ route('app.service_requests.create') }}" class="inline-block bg-black text-white font-bold py-3 px-6 rounded-xl text-sm">Solicitar visita</a>
            </div>
        @endif

        @if ($open->isNotEmpty() && $closed->isNotEmpty())
            <div class="request-filters" x-cloak role="group" aria-label="Filtrar solicitações">
                @foreach (['all' => 'Todas', 'open' => 'Em andamento', 'closed' => 'Encerradas'] as $key => $label)
                    <button type="button" @click="filter = '{{ $key }}'" :aria-pressed="filter === '{{ $key }}'">{{ $label }}</button>
                @endforeach
            </div>
        @endif
        @if ($open->isNotEmpty())
            <section x-show="filter !== 'closed'">
                <h2 class="text-sm font-bold text-gray-500 mb-3">Em andamento</h2>
                <div class="request-grid mb-8">
                    @foreach ($open as $item)
                        @include('client.partials.request-card', ['item' => $item])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($closed->isNotEmpty())
            <section x-show="filter !== 'open'">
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
