<x-client-layout>
    <div class="flex flex-col min-h-screen bg-white">
        <!-- Header -->
        <div class="px-6 pt-12 pb-6 border-b border-gray-100">
            <div class="flex items-center gap-4">
                <a href="{{ route('app.profile') }}" class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center hover:bg-gray-200 transition">
                    <svg class="w-5 h-5 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                </a>
                <h1 class="text-2xl font-black text-gray-900">Editar perfil</h1>
            </div>
        </div>

        <!-- Form -->
        <div class="px-6 pt-8 flex-1">
            <form action="{{ route('app.profile.update') }}" method="POST" class="space-y-6">
                @csrf
                
                <div>
                    <label class="block text-xs font-bold text-gray-400 mb-2">Nome completo</label>
                    <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}" class="w-full px-4 py-4 bg-gray-50 border-0 rounded-2xl text-lg font-bold text-gray-900 focus:ring-2 focus:ring-black transition" required>
                    @error('name')
                        <p class="text-red-500 text-sm mt-2 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-400 mb-2 flex justify-between">
                        <span>WhatsApp (Não editável)</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                    </label>
                    <input type="text" value="{{ auth()->user()->phone }}" class="w-full px-4 py-4 bg-gray-100 border-0 rounded-2xl text-lg font-bold text-gray-500 cursor-not-allowed" disabled>
                    <p class="text-xs text-gray-400 mt-2 font-bold">O número de telefone é sua chave de acesso e não pode ser alterado por aqui.</p>
                </div>

                @if ($askAddress ?? false)
                    {{-- Endereço usado para preencher novas solicitações (as já feitas guardam a própria cópia) --}}
                    <div class="pt-4 space-y-4">
                        <h2 class="text-lg font-black text-gray-900">Endereço</h2>
                        <p class="text-sm text-gray-500 -mt-2">Já vem preenchido nas suas solicitações. Com o ponto no mapa, o profissional acha o local mais fácil.</p>
                        <x-address-chooser :value="\App\Support\Address::fromUser(auth()->user())" :lat="auth()->user()->latitude" :lng="auth()->user()->longitude"
                            :required="false" saved-label="Seu endereço" change-label="Alterar" :reverse-url="route('app.service_requests.address_from_point')"
                            gps-hint="Use a localização só se estiver em casa agora." map-hint="Arraste o pino (ou toque no mapa) até a sua casa."
                            input-class="w-full px-4 py-3.5 bg-gray-50 border-0 rounded-2xl font-bold text-gray-900 placeholder:text-gray-400 placeholder:font-medium focus:ring-2 focus:ring-black transition"
                            label-class="block text-xs font-bold text-gray-400 mb-2" />
                    </div>
                @endif

                <div class="pt-8">
                    <button type="submit" class="w-full bg-black text-white font-black tracking-wide py-4 rounded-2xl text-lg active:scale-[0.98] transition-transform shadow-lg">
                        Salvar alterações
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-client-layout>

