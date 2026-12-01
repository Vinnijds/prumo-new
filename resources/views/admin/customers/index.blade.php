<x-app-layout>
    <x-slot name="header">Clientes</x-slot>

    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
        <div class="p-6 md:p-7 border-b border-gray-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <p class="text-sm text-gray-500 max-w-2xl">Clientes que se cadastraram pela sua empresa ou que já solicitaram visitas com ela.</p>
            <form method="GET" action="{{ route('admin.clientes.index') }}" class="w-full md:w-72 relative" role="search">
                <label for="customer-search" class="sr-only">Buscar cliente</label>
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input type="search" id="customer-search" name="search" value="{{ request('search') }}" class="block w-full pl-10 pr-4 py-2.5 border border-gray-200 !rounded-full text-sm placeholder-gray-400 focus:ring-2 focus:ring-brand focus:border-brand shadow-sm" placeholder="Buscar por nome ou telefone…">
            </form>
        </div>

        <div class="flex-1 overflow-x-auto">
            <table class="responsive-table w-full text-left text-sm text-gray-600">
                <thead class="text-xs font-bold text-gray-500 bg-gray-50/90">
                    <tr>
                        <th class="px-6 py-3.5 border-b border-gray-100">Cliente</th>
                        <th class="px-6 py-3.5 border-b border-gray-100">Telefone</th>
                        <th class="px-6 py-3.5 border-b border-gray-100">Idade</th>
                        <th class="px-6 py-3.5 border-b border-gray-100">Cliente desde</th>
                        <th class="px-6 py-3.5 border-b border-gray-100"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($clientes as $cliente)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td data-primary class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$cliente" />
                                    <span class="font-bold text-gray-900">{{ $cliente->name }}</span>
                                </div>
                            </td>
                            <td data-label="Telefone" class="px-6 py-4 whitespace-nowrap">{{ $cliente->phone ? \App\Support\Phone::format($cliente->phone) : '—' }}</td>
                            <td data-label="Idade" class="px-6 py-4">{{ $cliente->birthday ? \Carbon\Carbon::parse($cliente->birthday)->age . ' anos' : '—' }}</td>
                            <td data-label="Cliente desde" class="px-6 py-4 whitespace-nowrap">{{ $cliente->created_at->format('d/m/Y') }}</td>
                            <td data-actions class="px-6 py-4 whitespace-nowrap text-right">
                                @if ($cliente->pin_set_at)
                                    <form method="POST" action="{{ route('admin.clientes.reset_pin', $cliente->id) }}"
                                          data-confirm="Redefinir o PIN de {{ $cliente->name }}? Use quando o cliente esqueceu. No próximo acesso ele cria um novo." data-confirm-button="Redefinir PIN">
                                        @csrf
                                        <button class="px-3.5 py-1.5 rounded-full bg-brand/10 text-xs font-bold text-brand hover:bg-brand hover:text-white transition">Redefinir PIN</button>
                                    </form>
                                @else
                                    <span class="text-xs font-semibold text-gray-400">Sem PIN ainda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12">
                                @if(request()->filled('search'))
                                    <x-empty-state title="Nenhum cliente encontrado." description="Nenhum cliente corresponde a “{{ request('search') }}”. Confira o nome ou o telefone." />
                                @else
                                    <x-empty-state title="Nenhum cliente ainda." description="Os clientes aparecem aqui quando se cadastram pelo app ou solicitam uma visita." />
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination-bar :paginator="$clientes" singular="cliente" plural="clientes" />
    </div>
</x-app-layout>
