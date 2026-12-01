<x-client-layout showBottomNav="true">
    @php($I = \App\Models\ServiceRequestInterest::class)
    <div class="px-5 pt-8 pb-28" x-data="travelPanel()">
        <h1 class="text-2xl font-black text-gray-900">Serviços sem profissional</h1>
        <p class="text-sm text-gray-500 mt-1">Peça os serviços que quer fazer. Pedir não atribui: a empresa decide e, se escolher você, o serviço aparece na sua agenda.</p>

        @if (session('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mt-4 font-bold text-sm" role="status">{{ session('success') }}</div>
        @endif
        @if ($errors->has('interest'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl mt-4 font-bold text-sm" role="alert">{{ $errors->first('interest') }}</div>
        @endif

        <div class="mt-6">
            @include('installer.partials.travel-panel')
        </div>

        <div class="space-y-3">
            @forelse ($open as $request)
                @php($mine = $mine[$request->id] ?? null)
                <article class="bg-white rounded-3xl p-5 border border-gray-100 shadow-sm">
                    <p class="font-black text-gray-900">{{ $request->service->name }}</p>
                    <p class="text-sm text-gray-600">{{ $request->location->district }}, {{ $request->location->city }}/{{ $request->location->state }}</p>
                    @if ($preference = $request->preferenceLabel())
                        <p class="text-sm text-gray-600 mt-1">Preferência do cliente: {{ $preference }}</p>
                    @endif
                    @if ($request->description)
                        <p class="text-sm text-gray-700 mt-2 whitespace-pre-line">{{ \Illuminate\Support\Str::limit($request->description, 300) }}</p>
                    @endif
                    <p class="text-xs text-gray-400 mt-2">Recebida em {{ $request->created_at->format('d/m/Y') }}</p>
                    @include('installer.partials.travel-result', ['key' => 'servico-' . $request->id, 'ref' => 'r' . $request->id, 'url' => route('app.travel.estimate_request', $request)])

                    <div class="mt-3">
                        @if ($mine?->status === $I::PENDING)
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-sm font-bold text-amber-700">{{ $mine->label() }}</span>
                                <form method="POST" action="{{ route('app.open_requests.withdraw', $request) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="min-h-[44px] px-3 rounded-xl bg-gray-100 text-sm font-bold text-gray-700 whitespace-nowrap">Retirar pedido</button>
                                </form>
                            </div>
                        @elseif ($mine)
                            <span class="text-sm font-bold text-gray-500">{{ $mine->label() }}</span>
                        @else
                            <form method="POST" action="{{ route('app.open_requests.interest', $request) }}">
                                @csrf
                                <button class="w-full py-3 rounded-2xl bg-black text-white font-bold">Quero este serviço</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="bg-white rounded-3xl p-8 shadow-sm text-center border-dashed border-2 border-gray-200">
                    <h2 class="font-bold text-gray-900">Nenhum serviço sem profissional agora</h2>
                    <p class="text-sm text-gray-500 mt-1">Quando chegar uma solicitação nova, ela aparece aqui. Os serviços liberados para você ficam na sua agenda.</p>
                </div>
            @endforelse
        </div>

        @php($decided = $interests->where('status', '!=', $I::PENDING))
        @if ($decided->isNotEmpty())
            <h2 class="text-sm font-bold text-gray-500 mt-8 mb-2">Seus pedidos já decididos</h2>
            <ul class="space-y-2">
                @foreach ($decided as $interest)
                    <li class="bg-white rounded-2xl px-4 py-3 border border-gray-100 text-sm">
                        <div class="flex justify-between gap-3">
                            <span class="font-bold text-gray-900">{{ $interest->serviceRequest?->service?->name }} · {{ $interest->serviceRequest?->location?->district }}</span>
                            <span class="font-bold {{ $interest->status === $I::ASSIGNED ? 'text-green-700' : 'text-gray-500' }}">{{ $interest->label() }}</span>
                        </div>
                        @if ($interest->status === $I::ASSIGNED && $interest->serviceRequest)
                            @include('installer.partials.travel-result', ['key' => 'pedido-' . $interest->id, 'ref' => 'r' . $interest->service_request_id, 'url' => route('app.travel.estimate_request', $interest->serviceRequest)])
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-client-layout>
