<x-guest-layout>
    <div class="pv-surface min-h-screen flex items-center justify-center lg:justify-start px-4 py-10 sm:py-16 lg:pl-[12vw]">
        <main class="w-full max-w-[26.5rem] bg-white rounded-3xl shadow-2xl overflow-hidden border border-white/20">
            <div class="h-2 bg-brand" aria-hidden="true"></div>

            <div class="px-6 sm:px-9 pt-8 pb-9">
                <div class="flex items-center gap-4">
                    @if ($brand->logoUrl)
                        <img src="{{ $brand->logoUrl }}" alt="Logotipo de {{ $brand->name }}" class="w-14 h-14 rounded-full object-cover shrink-0">
                    @else
                        <span class="w-14 h-14 rounded-full bg-gray-900 text-white flex items-center justify-center shrink-0"><x-business-icon class="w-8 h-8" /></span>
                    @endif
                    <div class="min-w-0">
                        <h1 class="font-display font-extrabold text-3xl leading-none text-gray-900 text-balance">{{ $brand->name }}</h1>
                        <p class="mt-1 text-sm font-semibold text-gray-600">Painel administrativo</p>
                    </div>
                </div>

                <hr class="my-7 border-gray-200">

                <x-auth-session-status class="mb-5" :status="session('status')" role="status" />

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-700" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <div>
                        <label for="email" class="block text-sm font-bold text-gray-800 mb-1.5">E-mail</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               @error('email') aria-invalid="true" @enderror
                               class="block w-full min-h-[48px] rounded-xl border-gray-300 bg-white px-4 text-gray-900 shadow-sm focus:border-brand focus:ring-brand">
                    </div>

                    <div>
                        <div class="flex items-baseline justify-between mb-1.5">
                            <label for="password" class="text-sm font-bold text-gray-800">Senha</label>
                            @if (Route::has('password.request'))
                                <a href="{{ route('password.request') }}" class="text-sm font-semibold text-gray-600 underline underline-offset-2 hover:text-gray-900 rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">Esqueceu a senha?</a>
                            @endif
                        </div>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                               class="block w-full min-h-[48px] rounded-xl border-gray-300 bg-white px-4 text-gray-900 shadow-sm focus:border-brand focus:ring-brand">
                    </div>

                    <label for="remember_me" class="inline-flex items-center gap-2 min-h-[44px] cursor-pointer">
                        <input id="remember_me" type="checkbox" name="remember" class="w-5 h-5 rounded border-gray-300 text-brand focus:ring-brand">
                        <span class="text-sm text-gray-700">Lembrar de mim neste computador</span>
                    </label>

                    <button type="submit" :disabled="sending"
                            class="w-full min-h-[50px] rounded-full bg-brand text-white font-bold shadow-md hover:bg-brand-dark transition disabled:opacity-70 disabled:cursor-wait focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-gray-900">
                        <span x-show="!sending">Entrar</span>
                        <span x-show="sending" x-cloak>Entrando…</span>
                    </button>
                </form>

                <p class="mt-7 text-sm text-gray-600">
                    Acesso da equipe administrativa. Clientes e instaladores entram pelo app.
                    <a href="{{ rtrim(config('app.client_url'), '/') }}/" class="font-semibold text-gray-900 underline underline-offset-2 hover:text-brand rounded focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">Voltar ao site</a>
                </p>
            </div>
        </main>
    </div>
</x-guest-layout>
