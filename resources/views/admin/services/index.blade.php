<x-app-layout>
    <div>
        <div class="w-full">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-2xl font-black text-gray-900">Serviços</h1>
                <a href="{{ route('admin.services.create') }}" class="bg-brand hover:bg-brand-dark text-white font-bold py-2.5 px-5 rounded-xl transition shadow-sm flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                    Novo serviço
                </a>
            </div>

            <div class="bg-white overflow-hidden rounded-2xl shadow-sm border border-gray-100">
                <div class="p-6 text-gray-900 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500">Nome</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500">Preço</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500">Duração</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($services as $service)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $service->name }}</div>
                                        <div class="text-sm text-gray-500">{{ Str::limit($service->description, 50) }}</div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        R$ {{ number_format($service->price, 2, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ \App\Models\Visit::durationLabel((int) $service->duration_days) }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="{{ route('admin.services.edit', $service) }}" class="font-bold text-brand hover:underline mr-3">Editar</a>
                                        <form action="{{ route('admin.services.destroy', $service) }}" method="POST" class="inline-block" data-confirm="Excluir o serviço {{ $service->name }}? Ele deixa de aparecer para os clientes." data-confirm-button="Excluir">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-bold text-red-600 hover:underline">Excluir</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-12">
                                            <x-empty-state title="Nenhum serviço cadastrado." description="Adicione seu primeiro serviço para começar a receber agendamentos." />
                                        </td>
                                    </tr>
                            @endforelse
                        </tbody>
                    </table>
                    
                    <div class="mt-4">
                        {{ $services->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
