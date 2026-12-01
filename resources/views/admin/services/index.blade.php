<x-app-layout>
    <x-slot name="header">Serviços</x-slot>

    <div class="bg-white overflow-hidden rounded-3xl shadow-sm border border-gray-100 flex flex-col">
        <div class="p-6 md:p-7 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <p class="text-sm text-gray-500 max-w-2xl">Serviços exibidos no site e disponíveis para solicitação pelo cliente.</p>
            <a href="{{ route('admin.services.create') }}" class="bg-brand hover:bg-brand-dark text-white font-bold py-2.5 px-5 rounded-full transition shadow-sm shrink-0 inline-flex items-center gap-2 self-start sm:self-auto text-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"></path></svg>
                Novo serviço
            </a>
        </div>

        <div class="flex-1 overflow-x-auto">
            <table class="responsive-table min-w-full text-left text-sm">
                <thead class="bg-gray-50/90 text-xs font-bold text-gray-500">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 border-b border-gray-100">Nome</th>
                        <th scope="col" class="px-6 py-3.5 border-b border-gray-100">Preço</th>
                        <th scope="col" class="px-6 py-3.5 border-b border-gray-100">Duração</th>
                        <th scope="col" class="px-6 py-3.5 border-b border-gray-100 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-100">
                    @forelse ($services as $service)
                        <tr class="hover:bg-gray-50/70 transition-colors">
                            <td data-primary class="px-6 py-4">
                                <div class="font-bold text-gray-900">{{ $service->name }}</div>
                                @if ($service->description)
                                    <div class="text-xs text-gray-500 mt-0.5">{{ \Illuminate\Support\Str::limit($service->description, 70) }}</div>
                                @endif
                            </td>
                            <td data-label="Preço" class="px-6 py-4 whitespace-nowrap text-gray-700 font-semibold tabular-nums">
                                R$ {{ number_format($service->price, 2, ',', '.') }}
                            </td>
                            <td data-label="Duração" class="px-6 py-4 whitespace-nowrap">
                                <span class="inline-block px-3 py-1 rounded-full bg-gray-100 text-gray-800 text-xs font-bold">
                                    {{ \App\Models\Visit::durationLabel((int) $service->duration_days) }}
                                </span>
                            </td>
                            <td data-actions class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('admin.services.edit', $service) }}" class="px-3.5 py-1.5 rounded-full bg-brand/10 text-xs font-bold text-brand hover:bg-brand hover:text-white transition">Editar</a>
                                    <form action="{{ route('admin.services.destroy', $service) }}" method="POST" class="inline-block" data-confirm="Excluir o serviço {{ $service->name }}? Ele deixa de aparecer para os clientes." data-confirm-button="Excluir">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3.5 py-1.5 rounded-full bg-red-50 text-xs font-bold text-red-600 hover:bg-red-600 hover:text-white transition">Excluir</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12">
                                <x-empty-state title="Nenhum serviço cadastrado." description="Adicione seu primeiro serviço para começar a receber solicitações." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination-bar :paginator="$services" singular="serviço" plural="serviços" />
    </div>
</x-app-layout>
