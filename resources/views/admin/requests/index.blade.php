<x-app-layout>
    <x-slot name="header">Solicitações</x-slot>

    @php
        $statuses = \App\Enums\ServiceRequestStatus::cases();
    @endphp

    <div x-data="{ q: '', match(text) { return !this.q.trim() || text.includes(this.q.trim().toLowerCase()); } }">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-6">
            <nav class="flex flex-wrap gap-2" aria-label="Situação das solicitações">
                @foreach ($statuses as $item)
                    <a href="{{ route('admin.service_requests.index', ['situacao' => $item->value]) }}"
                       @if ($item === $status) aria-current="page" @endif
                       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-sm font-bold transition {{ $item === $status ? 'bg-brand text-white shadow-sm' : 'bg-white text-gray-600 hover:text-gray-900 border border-gray-200/70 shadow-sm' }}">
                        <span>{{ $item->shortLabel() }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-xs tabular-nums {{ $item === $status ? 'bg-black/15' : 'bg-gray-100 text-gray-500' }}">{{ $counts[$item->value] ?? 0 }}</span>
                        @if (($waitingRelease[$item->value] ?? 0) > 0)
                            <span class="inline-block w-2 h-2 rounded-full {{ $item === $status ? 'bg-current' : 'bg-brand' }}" title="{{ $waitingRelease[$item->value] }} com instalador aguardando liberação"></span>
                            <span class="sr-only">({{ $waitingRelease[$item->value] }} aguardando liberação)</span>
                        @endif
                    </a>
                @endforeach
            </nav>

            @if ($requests->isNotEmpty())
                <div class="relative w-full lg:w-64 shrink-0">
                    <svg class="pointer-events-none w-4 h-4 text-gray-400 absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="search" x-model="q" placeholder="Filtrar nesta lista…" aria-label="Filtrar solicitações visíveis"
                           class="w-full !rounded-full pl-10 pr-8 py-2 bg-white text-sm border border-gray-200 focus:border-brand focus:ring-brand shadow-sm">
                    <button type="button" x-show="q" x-cloak @click="q = ''" aria-label="Limpar busca"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-5 h-5 rounded-full bg-gray-100 text-gray-500 hover:text-gray-900 flex items-center justify-center text-xs font-bold">×</button>
                </div>
            @endif
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="responsive-table w-full text-left text-sm">
                    <thead class="bg-gray-50 text-xs text-gray-500">
                        <tr>
                            <th class="px-6 py-3.5">Solicitação</th>
                            <th class="px-6 py-3.5">Cliente</th>
                            <th class="px-6 py-3.5">Local</th>
                            <th class="px-6 py-3.5">{{ $status === \App\Enums\ServiceRequestStatus::Scheduled ? 'Próxima visita' : 'Recebida em' }}</th>
                            <th class="px-6 py-3.5"><span class="sr-only">Abrir</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($requests as $item)
                            @php
                                $next = $item->activeVisits->first();
                                $searchKey = mb_strtolower("#{$item->id} {$item->service->name} {$item->customer->name} {$item->contact_phone} {$item->location->city} {$item->location->district} {$item->description}");
                            @endphp
                            <tr x-show="match(@js($searchKey))" class="hover:bg-gray-50/80 transition-colors">
                                <td data-primary class="px-6 py-4 {{ $item->pendingInterests->isNotEmpty() ? 'md:shadow-[inset_4px_0_0_rgb(var(--brand-rgb))]' : '' }}">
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
                                                                class="group inline-flex items-center gap-2 min-h-[40px] pl-1.5 pr-3.5 rounded-full border-2 border-brand/40 text-sm font-bold text-gray-900 transition-colors hover:bg-brand/20 hover:border-brand focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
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
                                <td data-label="Cliente" class="px-6 py-4">
                                    <span class="block font-semibold text-gray-900">{{ $item->customer->name }}</span>
                                    <span class="block text-gray-500">{{ \App\Support\Phone::format($item->contact_phone) }}</span>
                                </td>
                                <td data-label="Local" class="px-6 py-4">
                                    <span class="block text-gray-900">{{ $item->location->city }}/{{ $item->location->state }}</span>
                                    <span class="block text-gray-500">{{ $item->location->district }}</span>
                                </td>
                                <td data-label="{{ $status === \App\Enums\ServiceRequestStatus::Scheduled ? 'Próxima visita' : 'Recebida em' }}" class="px-6 py-4 whitespace-nowrap text-gray-700">
                                    @if ($next)
                                        {{ $next->period_label }} · {{ $next->professional->name }}
                                    @else
                                        {{ $item->created_at->format('d/m/Y H:i') }}
                                    @endif
                                </td>
                                <td data-actions class="px-6 py-4 text-right">
                                    <a href="{{ route('admin.service_requests.show', $item) }}" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-brand/10 text-brand font-bold hover:bg-brand hover:text-white transition">Abrir</a>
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
    </div>
</x-app-layout>
