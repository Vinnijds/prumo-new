<x-app-layout>
    <x-slot name="header">Solicitações</x-slot>

    @php($statuses = \App\Enums\ServiceRequestStatus::cases())

    <nav class="flex flex-wrap gap-2 mb-6" aria-label="Situação das solicitações">
        @foreach ($statuses as $item)
            <a href="{{ route('admin.service_requests.index', ['situacao' => $item->value]) }}"
               @if ($item === $status) aria-current="page" @endif
               class="px-4 py-2 rounded-xl text-sm font-bold transition {{ $item === $status ? 'bg-brand text-white shadow-sm' : 'bg-white text-gray-600 hover:text-gray-900 shadow-sm' }}">
                {{ $item->shortLabel() }}
                <span class="ml-1 tabular-nums {{ $item === $status ? 'text-white/80' : 'text-gray-400' }}">{{ $counts[$item->value] ?? 0 }}</span>
                @if (($waitingRelease[$item->value] ?? 0) > 0)
                    <span class="inline-block w-2 h-2 ml-1 align-middle rounded-full {{ $item === $status ? 'bg-white' : 'bg-brand' }}" title="{{ $waitingRelease[$item->value] }} com instalador aguardando liberação"></span>
                    <span class="sr-only">({{ $waitingRelease[$item->value] }} aguardando liberação)</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs text-gray-500">
                    <tr>
                        <th class="px-6 py-3">Solicitação</th>
                        <th class="px-6 py-3">Cliente</th>
                        <th class="px-6 py-3">Local</th>
                        <th class="px-6 py-3">{{ $status === \App\Enums\ServiceRequestStatus::Scheduled ? 'Próxima visita' : 'Recebida em' }}</th>
                        <th class="px-6 py-3"><span class="sr-only">Abrir</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($requests as $item)
                        @php($next = $item->activeVisits->first())
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 {{ $item->pendingInterests->isNotEmpty() ? 'shadow-[inset_4px_0_0_rgb(var(--brand-rgb))]' : '' }}">
                                <span class="font-bold text-gray-900">#{{ $item->id }} · {{ $item->service->name }}</span>
                                @if ($item->description)
                                    <span class="block text-gray-500 truncate max-w-xs">{{ $item->description }}</span>
                                @endif
                                @if ($item->pendingInterests->isNotEmpty())
                                    {{-- Um clique no nome libera para aquele profissional; detalhes (quando pediu etc.) ficam em Abrir --}}
                                    <div class="mt-3">
                                        <p class="text-xs font-bold text-gray-500">Clique no nome para liberar</p>
                                        <div class="mt-1.5 flex flex-wrap gap-2">
                                            @foreach ($item->pendingInterests as $interest)
                                                <form method="POST" action="{{ route('admin.service_requests.release', [$item, $interest]) }}">
                                                    @csrf
                                                    <button type="submit" aria-label="Liberar para {{ $interest->professional->name }}" title="Liberar para {{ $interest->professional->name }}"
                                                            class="group inline-flex items-center gap-2 min-h-[40px] pl-1.5 pr-3 rounded-full border-2 border-brand/40 text-sm font-bold text-gray-900 transition-colors hover:bg-brand/20 hover:border-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
                                                        <x-avatar :user="$interest->professional" size="w-7 h-7 text-[11px]" />
                                                        {{ $interest->professional->name }}
                                                        <svg class="w-4 h-4 opacity-0 -ml-1 group-hover:opacity-100 group-focus-visible:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                    </button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4">
                                <span class="block text-gray-900">{{ $item->customer->name }}</span>
                                <span class="block text-gray-500">{{ \App\Support\Phone::format($item->contact_phone) }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="block text-gray-900">{{ $item->location->city }}/{{ $item->location->state }}</span>
                                <span class="block text-gray-500">{{ $item->location->district }}</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($next)
                                    {{ $next->period_label }} · {{ $next->professional->name }}
                                @else
                                    {{ $item->created_at->format('d/m/Y H:i') }}
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.service_requests.show', $item) }}" class="font-bold text-brand hover:underline">Abrir</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12">
                                <x-empty-state :title="'Nenhuma solicitação ' . mb_strtolower($status->shortLabel()) . '.'" description="As solicitações enviadas pelos clientes aparecem aqui." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="px-6 py-4 border-t border-gray-100">{{ $requests->links() }}</div>
        @endif
    </div>
</x-app-layout>
