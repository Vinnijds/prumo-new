<x-app-layout>
    <x-slot name="header">Instaladores</x-slot>

    {{-- Código de indicação do admin --}}
    @include('partials.referral-code', ['generateRoute' => route('admin.referral.generate'), 'revokeRoute' => route('admin.referral.revoke')])

    {{-- Pedidos de cadastro feitos pelos próprios profissionais: só entram depois de aprovados aqui --}}
    @if ($applications->isNotEmpty() || $errors->has('application'))
        <section class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8 mb-6" aria-labelledby="applications-title">
            <h2 id="applications-title" class="text-lg font-black text-gray-900">Pedidos de cadastro <span class="text-gray-500 font-bold">({{ $applications->count() }})</span></h2>
            <p class="text-sm text-gray-500 mt-1">Confira se a pessoa trabalha mesmo com a empresa antes de aprovar. Só depois da aprovação ela consegue entrar no app.</p>
            <x-input-error :messages="$errors->get('application')" class="mt-3" />

            <ul class="mt-5 divide-y divide-gray-100">
                @foreach ($applications as $application)
                    <li class="py-4 flex flex-col lg:flex-row lg:items-start gap-4 {{ $application->referred_by ? 'border-l-4 border-brand pl-4' : '' }}">
                        <div class="flex-1 min-w-0">
                            <p class="font-bold text-gray-900">{{ $application->name }}</p>
                            @if ($application->referrer)
                                <p class="inline-block mt-1 text-xs font-bold px-2 py-0.5 rounded-full bg-brand/10 text-brand">Indicado por: {{ $application->referrer->name }}</p>
                            @endif
                            <p class="text-sm text-gray-600">{{ $application->email }} · {{ \App\Support\Phone::format($application->phone) }}</p>
                            <p class="text-xs text-gray-500 mt-1">Pedido em {{ $application->created_at->format('d/m/Y \à\s H:i') }}</p>
                            @if ($application->message)
                                <p class="text-sm text-gray-700 mt-2 whitespace-pre-line">{{ $application->message }}</p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-start gap-2 shrink-0">
                            <form method="POST" action="{{ route('admin.professional_applications.approve', $application) }}">
                                @csrf
                                <button class="px-4 py-2 rounded-xl bg-brand text-white font-bold text-sm">Aprovar</button>
                            </form>
                            <details>
                                <summary class="cursor-pointer px-4 py-2 rounded-xl text-sm font-bold text-red-600">Recusar</summary>
                                <form method="POST" action="{{ route('admin.professional_applications.reject', $application) }}" class="mt-2 space-y-2 w-64">
                                    @csrf
                                    <textarea name="reason" rows="2" maxlength="500" placeholder="Motivo (a pessoa verá ao tentar entrar)" class="w-full rounded-xl border-gray-300 text-sm" aria-label="Motivo da recusa"></textarea>
                                    <button class="w-full px-4 py-2 rounded-xl bg-red-600 text-white font-bold text-sm">Recusar pedido</button>
                                </form>
                            </details>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif


    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden flex flex-col">
        <div class="p-6 md:p-8 border-b border-gray-50 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <p class="text-sm text-gray-500 max-w-2xl"> Instaladores que recebem as visitas agendadas pela empresa. </p>
            <a href="{{ route('admin.professionals.create') }}" class="bg-brand hover:bg-brand-dark text-white font-bold py-2.5 px-5 rounded-xl transition shadow-sm shrink-0 flex items-center gap-2 self-start md:self-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                Novo instalador
            </a>
        </div>

        <div class="flex-1 overflow-x-auto">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="text-sm font-semibold text-gray-900 bg-white">
                    <tr>
                        <th class="px-6 py-4 border-b border-gray-100">Instalador</th>
                        <th class="px-6 py-4 border-b border-gray-100">Telefone</th>
                        <th class="px-6 py-4 border-b border-gray-100">Cargo</th>
                        <th class="px-6 py-4 border-b border-gray-100">Status</th>
                        <th class="px-6 py-4 border-b border-gray-100 text-right">Ações</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    @forelse($professionals as $professional)
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :user="$professional" />
                                    <div class="min-w-0">
                                        <span class="font-medium text-gray-900 block">{{ $professional->name }}</span>
                                        <span class="text-xs text-gray-500">{{ $professional->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $professional->phone ?: '—' }}</td>
                            <td class="px-6 py-4">{{ $professional->job_title ?: 'Instalador' }}</td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full {{ $professional->status === 'active' ? 'bg-green-500' : 'bg-gray-400' }}" aria-hidden="true"></span>
                                    <span class="text-gray-600">{{ $professional->status === 'active' ? 'Ativo' : 'Inativo' }}</span>
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex justify-end gap-3">
                                    @if ($professional->avatar)
                                        {{-- Foto imprópria: remove sem pedir ao profissional; ele pode cadastrar outra --}}
                                        <form action="{{ route('admin.professionals.avatar.destroy', $professional) }}" method="POST"
                                              data-confirm="Remover a foto de {{ $professional->name }}? Ele poderá cadastrar outra." data-confirm-button="Remover foto">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-gray-400 hover:text-red-600 transition" title="Remover foto" aria-label="Remover a foto de {{ $professional->name }}">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.66-.9l.82-1.2A2 2 0 0110.07 4h3.86a2 2 0 011.66.9l.82 1.2a2 2 0 001.66.9H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 4l16 16"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.professionals.edit', $professional) }}" class="text-gray-400 hover:text-brand transition" title="Editar" aria-label="Editar {{ $professional->name }}">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                    </a>
                                    <form action="{{ route('admin.professionals.destroy', $professional) }}" method="POST"
                                          data-confirm="Remover {{ $professional->name }} da equipe? O histórico de atendimentos é mantido." data-confirm-button="Remover">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-gray-400 hover:text-red-600 transition" title="Remover" aria-label="Remover {{ $professional->name }}">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12">
                                <x-empty-state :title="'Nenhum instalador cadastrado.'" :description="'Cadastre o primeiro instalador para começar.'" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-gray-100 flex flex-wrap gap-3 items-center justify-between">
            <span class="text-sm text-gray-500">Exibindo {{ $professionals->count() }} de {{ $professionals->total() }} {{ $professionals->total() !== 1 ? 'instaladores' : 'instalador' }}.</span>
            @if($professionals->hasPages())
                <nav class="flex gap-1" aria-label="Paginação">
                    @if ($professionals->onFirstPage())
                        <span class="px-3 py-1 text-sm font-medium text-gray-400">Anterior</span>
                    @else
                        <a href="{{ $professionals->previousPageUrl() }}" class="px-3 py-1 text-sm font-medium text-brand hover:underline">Anterior</a>
                    @endif

                    @foreach ($professionals->getUrlRange(1, $professionals->lastPage()) as $page => $url)
                        @if ($page == $professionals->currentPage())
                            <span aria-current="page" class="px-3 py-1 text-sm font-medium bg-brand text-white rounded-full flex items-center justify-center min-w-[28px] h-[28px]">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="px-3 py-1 text-sm font-medium text-brand hover:underline flex items-center justify-center min-w-[28px] h-[28px]">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($professionals->hasMorePages())
                        <a href="{{ $professionals->nextPageUrl() }}" class="px-3 py-1 text-sm font-medium text-brand hover:underline">Próxima</a>
                    @else
                        <span class="px-3 py-1 text-sm font-medium text-gray-400">Próxima</span>
                    @endif
                </nav>
            @endif
        </div>
    </div>
</x-app-layout>
