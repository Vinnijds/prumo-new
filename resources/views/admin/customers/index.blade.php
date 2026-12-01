<x-app-layout>
    <x-slot name="header">Clientes</x-slot>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
        <div class="p-6 md:p-8 border-b border-gray-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <p class="text-sm text-gray-500 max-w-2xl">Clientes que se cadastraram pela sua empresa ou que já agendaram com ela.</p>
            <form method="GET" action="{{ route('admin.clientes.index') }}" class="w-full md:w-72 relative" role="search">
                <label for="customer-search" class="sr-only">Buscar cliente</label>
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="text" id="customer-search" name="search" value="{{ request('search') }}" class="block w-full pl-10 pr-3 py-2 border border-gray-200 rounded-xl text-sm placeholder-gray-400 focus:ring-2 focus:ring-brand focus:border-brand" placeholder="Buscar por nome ou telefone...">
            </form>
        </div>

        <div class="flex-1 overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="text-sm font-semibold text-gray-900 bg-white">
                    <tr>
                        <th class="px-6 py-4 border-b border-gray-100">Cliente</th>
                        <th class="px-6 py-4 border-b border-gray-100">Telefone</th>
                        <th class="px-6 py-4 border-b border-gray-100">Idade</th>
                        <th class="px-6 py-4 border-b border-gray-100">Cliente desde</th>
                        <th class="px-6 py-4 border-b border-gray-100"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($clientes as $cliente)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    @if($cliente->avatar)
                                        <img src="{{ Storage::disk('public')->url($cliente->avatar) }}" alt="" class="h-10 w-10 rounded-full object-cover shrink-0">
                                    @else
                                        <span class="h-10 w-10 rounded-full bg-brand/10 text-brand font-bold flex items-center justify-center shrink-0" aria-hidden="true">{{ mb_strtoupper(mb_substr($cliente->name, 0, 1)) }}</span>
                                    @endif
                                    <span class="font-medium text-gray-900">{{ $cliente->name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $cliente->phone ?: '—' }}</td>
                            <td class="px-6 py-4">{{ $cliente->birthday ? \Carbon\Carbon::parse($cliente->birthday)->age . ' anos' : '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $cliente->created_at->format('d/m/Y') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                @if ($cliente->pin_set_at)
                                    <form method="POST" action="{{ route('admin.clientes.reset_pin', $cliente->id) }}"
                                          data-confirm="Redefinir o PIN de {{ $cliente->name }}? Use quando o cliente esqueceu. No próximo acesso ele cria um novo." data-confirm-button="Redefinir PIN">
                                        @csrf
                                        <button class="text-sm font-bold text-brand hover:underline">Redefinir PIN</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">Sem PIN ainda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12">
                                @if(request()->filled('search'))
                                    <x-empty-state title="Nenhum cliente encontrado." description="Nenhum cliente corresponde a “{{ request('search') }}”. Confira o nome ou o telefone." />
                                @else
                                    <x-empty-state title="Nenhum cliente ainda." description="Os clientes aparecem aqui quando se cadastram pelo app ou agendam na sua empresa." />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 flex flex-wrap gap-3 items-center justify-between">
            <span class="text-sm text-gray-500">Exibindo {{ $clientes->count() }} de {{ $clientes->total() }} {{ $clientes->total() === 1 ? 'cliente' : 'clientes' }}.</span>
            @if($clientes->hasPages())
                <nav class="flex gap-1" aria-label="Paginação">
                    @if ($clientes->onFirstPage())
                        <span class="px-3 py-1 text-sm font-medium text-gray-400">Anterior</span>
                    @else
                        <a href="{{ $clientes->previousPageUrl() }}" class="px-3 py-1 text-sm font-medium text-brand hover:underline">Anterior</a>
                    @endif

                    @foreach ($clientes->getUrlRange(1, $clientes->lastPage()) as $page => $url)
                        @if ($page == $clientes->currentPage())
                            <span aria-current="page" class="px-3 py-1 text-sm font-medium bg-brand text-white rounded-full flex items-center justify-center min-w-[28px] h-[28px]">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="px-3 py-1 text-sm font-medium text-brand hover:underline flex items-center justify-center min-w-[28px] h-[28px]">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($clientes->hasMorePages())
                        <a href="{{ $clientes->nextPageUrl() }}" class="px-3 py-1 text-sm font-medium text-brand hover:underline">Próxima</a>
                    @else
                        <span class="px-3 py-1 text-sm font-medium text-gray-400">Próxima</span>
                    @endif
                </nav>
            @endif
        </div>
    </div>
</x-app-layout>
