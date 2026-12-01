<x-client-layout showBottomNav="true">
    @php($I = \App\Models\ServiceRequestInterest::class)
    <div class="portal-home" x-data="travelPanel()">
        <div class="mb-6">
            <h1 class="text-3xl font-black text-gray-900">Serviços sem profissional</h1>
            <p class="text-sm text-gray-500 mt-1 max-w-2xl">Peça os serviços que quer fazer. Pedir não atribui: a empresa decide e, se escolher você, o serviço aparece na sua agenda.</p>
        </div>

        @if ($errors->has('interest'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl mb-5 font-bold text-sm" role="alert">{{ $errors->first('interest') }}</div>
        @endif

        <div class="installer-columns">
        <div class="space-y-3.5">
            @forelse ($open as $request)
                @php($mine = $mine[$request->id] ?? null)
                <article class="interactive-card bg-white rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <p class="font-black text-lg text-gray-900">{{ $request->service->name }}</p>
                        <span class="shrink-0 text-xs font-semibold text-gray-400">{{ $request->created_at->format('d/m') }}</span>
                    </div>
                    <p class="text-sm text-gray-600 mt-1">{{ $request->location->district }}, {{ $request->location->city }}/{{ $request->location->state }}</p>
                    @if ($preference = $request->preferenceLabel())
                        <p class="inline-block mt-2 px-3 py-1 rounded-full bg-brand/10 text-xs font-bold text-brand">Preferência: {{ $preference }}</p>
                    @endif
                    @if ($request->description)
                        <p class="text-sm text-gray-700 mt-2.5 whitespace-pre-line leading-relaxed">{{ \Illuminate\Support\Str::limit($request->description, 300) }}</p>
                    @endif
                    @include('installer.partials.travel-result', ['key' => 'servico-' . $request->id, 'ref' => 'r' . $request->id, 'url' => route('app.travel.estimate_request', $request)])

                    <div class="mt-4 pt-3.5 border-t border-gray-100">
                        @if ($mine?->status === $I::PENDING)
                            <div class="flex items-center justify-between gap-3">
                                <span class="inline-flex items-center gap-1.5 text-sm font-bold text-amber-700">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse" aria-hidden="true"></span>
                                    {{ $mine->label() }}
                                </span>
                                <form method="POST" action="{{ route('app.open_requests.withdraw', $request) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="min-h-[42px] px-4 rounded-full bg-gray-100 hover:bg-gray-200 text-sm font-bold text-gray-700 whitespace-nowrap transition">Retirar pedido</button>
                                </form>
                            </div>
                        @elseif ($mine)
                            <span class="text-sm font-bold text-gray-500">{{ $mine->label() }}</span>
                        @else
                            <form method="POST" action="{{ route('app.open_requests.interest', $request) }}">
                                @csrf
                                <button class="w-full py-3.5 rounded-full bg-brand hover:bg-brand-dark text-white font-bold shadow-sm transition">Quero este serviço</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <x-empty-state title="Nenhum serviço sem profissional agora" description="Quando chegar uma solicitação nova, ela aparece aqui. Os serviços liberados para você ficam na sua agenda." />
            @endforelse
        </div>

        <aside class="space-y-6">
            @include('installer.partials.travel-panel')

            @php($decided = $interests->where('status', '!=', $I::PENDING))
            @if ($decided->isNotEmpty())
                <section class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Seus pedidos já decididos</h2>
                    <ul class="space-y-2.5">
                        @foreach ($decided as $interest)
                            <li class="rounded-2xl px-4 py-3 bg-gray-50 border border-gray-100 text-sm">
                                <div class="flex justify-between gap-3">
                                    <span class="font-bold text-gray-900">{{ $interest->serviceRequest?->service?->name }} · {{ $interest->serviceRequest?->location?->district }}</span>
                                    <span class="shrink-0 font-bold {{ $interest->status === $I::ASSIGNED ? 'text-green-700' : 'text-gray-500' }}">{{ $interest->label() }}</span>
                                </div>
                                @if ($interest->status === $I::ASSIGNED && $interest->serviceRequest)
                                    @include('installer.partials.travel-result', ['key' => 'pedido-' . $interest->id, 'ref' => 'r' . $interest->service_request_id, 'url' => route('app.travel.estimate_request', $interest->serviceRequest)])
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </aside>
        </div>
    </div>
</x-client-layout>
