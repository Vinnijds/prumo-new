<x-client-layout>
    <div class="flex flex-col min-h-screen bg-white" x-data="{ tab: @js($tab ?? 'customer') }">
        @if ($business ?? null)
            {{-- Empresa escolhida: a página é dela (logo, nome e cor); o cadastro e o login valem só para ela --}}
            <header class="auth-hero px-6 pt-8 pb-8" aria-label="Entrando em {{ $business->name }}">
                @if ($business->logo_url)
                    <img src="{{ $business->logo_url }}" alt="Logotipo de {{ $business->name }}" class="w-14 h-14 rounded-2xl object-cover bg-white ring-4 ring-white/30">
                @else
                    <div class="w-14 h-14 rounded-2xl bg-black/15 flex items-center justify-center" aria-hidden="true">
                        <x-business-icon :type="$business->type" class="w-10 h-10" />
                    </div>
                @endif
                <h1 class="mt-5 text-4xl font-black leading-[0.95] break-words">{{ $business->name }}</h1>
                <p class="mt-2 text-base font-semibold opacity-80" x-show="tab === 'customer'">
                    Peça uma visita técnica e acompanhe cada etapa até a conclusão.
                </p>
                <p class="mt-2 text-base font-semibold opacity-80" x-show="tab === 'professional'" style="display: none;">Área do instalador: acesse suas visitas.</p>
            </header>

        @else
            <!-- Header -->
            <div class="px-6 pt-8 pb-4">
                <h1 class="text-3xl font-black text-gray-900 leading-tight" x-show="tab === 'customer'">Vamos<br>Começar.</h1>
                <h1 class="text-3xl font-black text-gray-900 leading-tight" x-show="tab === 'professional'" style="display: none;">Área do<br>Instalador.</h1>
                <p class="text-gray-500 mt-2 text-sm" x-show="tab === 'customer'">Digite seu número para entrar ou se cadastrar rapidamente na empresa.</p>
                <p class="text-gray-500 mt-2 text-sm" x-show="tab === 'professional'" style="display: none;">Acesse suas visitas e serviços.</p>
            </div>
        @endif

        <!-- Tabs -->
        <div class="px-6 mb-6 {{ ($business ?? null) ? 'pt-8' : '' }}">
            <div class="bg-gray-100 p-1 rounded-xl flex gap-1">
                {{-- Cada aba é uma página: cliente e profissional têm sessões separadas (dá para ficar logado nos dois) --}}
                <a href="{{ route('app.login') }}" @if (($tab ?? 'customer') === 'customer') aria-current="page" @endif
                   class="flex-1 py-2 rounded-lg text-sm font-bold text-center transition-all {{ ($tab ?? 'customer') === 'customer' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700' }}">
                    Sou Cliente
                </a>
                <a href="{{ route('app.professional.login.page') }}" @if (($tab ?? 'customer') === 'professional') aria-current="page" @endif
                   class="flex-1 py-2 rounded-lg text-sm font-bold text-center transition-all {{ ($tab ?? 'customer') === 'professional' ? 'bg-white shadow-sm text-gray-900' : 'text-gray-500 hover:text-gray-700' }}">
                    Sou Profissional
                </a>
            </div>
        </div>

        @if (($tab ?? 'customer') === 'customer')
        <!-- Form Cliente (OTP) -->
        <div class="px-6 flex-1">
            @php
                // Etapa do login: telefone → PIN (quem já tem) ou criação do PIN (1º acesso)
                $step = session('login_step');
                $isNew = (bool) session('login_new');
                $field = 'w-full px-4 py-4 bg-gray-100/80 border-0 rounded-2xl text-lg font-bold text-gray-900 focus:ring-2 focus:ring-brand transition';
            @endphp
            <form action="{{ route('app.send_code') }}" method="POST" class="space-y-6">
                @csrf

                <div>
                    <label for="phone" class="block text-sm font-bold text-gray-700 mb-2">Seu WhatsApp</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-400 font-bold text-lg">+55</span>
                        <input type="tel" data-mask="phone" name="phone" id="phone" value="{{ old('phone') }}" placeholder="(11) 99999-9999" class="{{ $field }} pl-16 {{ $step ? 'text-gray-500' : '' }}" required @if ($step) readonly @endif>
                    </div>
                    @if ($step)
                        <a href="{{ route('app.login') }}" class="inline-block text-sm font-bold text-brand mt-2">Usar outro número</a>
                    @endif
                    @error('phone')
                        <p class="text-red-500 text-sm mt-2 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                @if ($step === 'pin')
                    <div>
                        <label for="pin" class="block text-sm font-bold text-gray-700 mb-2">Seu PIN</label>
                        <input type="password" name="pin" id="pin" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="current-password" autofocus required class="{{ $field }} tracking-[0.5em]">
                        @error('pin')
                            <p class="text-red-500 text-sm mt-2 font-medium">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-2">Esqueceu o PIN? Peça à empresa para redefinir; no próximo acesso você cria outro.</p>
                    </div>
                @elseif ($step === 'create')
                    <div class="bg-brand/10 border border-brand/20 text-brand-dark p-4 rounded-2xl text-sm flex gap-3 items-start">
                        <span class="text-xl" aria-hidden="true">🔒</span>
                        <p class="font-medium">{{ $isNew ? 'Primeira vez aqui? Informe seu nome e crie' : 'Para proteger seus dados, crie' }} um PIN de 4 a 6 números. Ele será pedido sempre que você entrar.</p>
                    </div>
                    @if ($isNew)
                        <div>
                            <label for="name" class="block text-sm font-bold text-gray-700 mb-2">Seu nome completo</label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" placeholder="Ex: João da Silva" autocomplete="name" required class="{{ $field }}">
                            @error('name')
                                <p class="text-red-500 text-sm mt-2 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="pin" class="block text-sm font-bold text-gray-700 mb-2">Crie o PIN</label>
                            <input type="password" name="pin" id="pin" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="new-password" required class="{{ $field }} tracking-[0.4em]">
                        </div>
                        <div>
                            <label for="pin_confirmation" class="block text-sm font-bold text-gray-700 mb-2">Repita</label>
                            <input type="password" name="pin_confirmation" id="pin_confirmation" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="new-password" required class="{{ $field }} tracking-[0.4em]">
                        </div>
                    </div>
                    @error('pin')
                        <p class="text-red-500 text-sm font-medium">{{ $message }}</p>
                    @enderror
                @endif

                <div class="pt-4">
                    <button type="submit" class="w-full bg-brand text-white font-black tracking-wide py-4 rounded-2xl text-lg active:scale-[0.98] transition-transform">
                        {{ $step === 'pin' ? 'Entrar' : ($step === 'create' ? 'Criar PIN e entrar' : 'Continuar') }}
                    </button>
                </div>
            </form>
        </div>

        @else
        <!-- Form Profissional (Email/Senha) -->
        <div class="px-6 flex-1">
            @if (session('success'))
                <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-4 font-bold text-sm" role="status">{{ session('success') }}</div>
            @endif
            <form action="{{ route('app.professional.login') }}" method="POST" class="space-y-4">
                @csrf
                
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">E-mail</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="seu@email.com" class="w-full px-4 py-4 bg-gray-100/80 border-0 rounded-2xl text-lg font-bold text-gray-900 focus:ring-2 focus:ring-brand transition" required>
                    @error('email')
                        <p class="text-red-500 text-sm mt-2 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">Senha</label>
                    <input type="password" name="password" placeholder="••••••••" class="w-full px-4 py-4 bg-gray-100/80 border-0 rounded-2xl text-lg font-bold text-gray-900 focus:ring-2 focus:ring-brand transition" required>
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-brand text-white font-black tracking-wide py-4 rounded-2xl text-lg active:scale-[0.98] transition-transform">
                        Entrar no Painel
                    </button>
                </div>
            </form>
            <p class="text-center text-sm text-gray-500 mt-6 pb-10">Ainda não tem acesso? <a href="{{ route('app.professional.apply') }}" class="font-bold text-gray-900 underline">Peça seu cadastro</a></p>
        </div>
        @endif
    </div>
</x-client-layout>
