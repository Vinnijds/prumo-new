{{-- Verificação em 2 etapas: tela onde o cliente digita o código de 4 dígitos (só com OTP_ENABLED=true) --}}
<x-client-layout>
    <div class="flex flex-col min-h-screen bg-white">
        <!-- Header -->
        <div class="px-6 pt-12 pb-6">
            <a href="{{ route('app.login') }}" class="inline-flex mb-8 w-12 h-12 bg-gray-100 items-center justify-center rounded-full text-gray-900 hover:bg-gray-200 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h1 class="text-3xl font-black text-gray-900 leading-tight">Código de<br>acesso.</h1>
            <p class="text-gray-500 mt-3 text-sm">Enviamos um código de 4 dígitos para o seu celular <strong class="text-gray-900 font-bold block mt-1">{{ $phone }}</strong></p>
        </div>

        @if(session('dev_otp_code'))
            <div class="mx-6 mb-8 bg-green-50 border border-green-200 text-green-800 px-5 py-4 rounded-2xl shadow-sm flex flex-col justify-center items-center gap-1">
                <span class="text-xs font-bold text-green-600">Código de teste (ambiente de desenvolvimento)</span>
                <span class="font-black text-4xl tracking-[0.2em]">{{ session('dev_otp_code') }}</span>
            </div>
        @endif

        <!-- Form -->
        <div class="px-6 flex-1">
            <form action="{{ route('app.verify.code') }}" method="POST" class="space-y-8">
                @csrf
                <input type="hidden" name="phone" value="{{ $phone }}">
                
                <div>
                    <input type="text" name="code" maxlength="4" class="w-full text-center tracking-[1em] py-5 bg-gray-100/80 border-0 rounded-2xl text-4xl font-black text-gray-900 focus:ring-2 focus:ring-black placeholder-gray-300" placeholder="••••" required autofocus>
                    @error('code')
                        <p class="text-red-500 text-sm mt-4 text-center font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-4">
                    <button type="submit" class="w-full bg-black text-white font-black tracking-wide py-4 rounded-2xl text-lg active:scale-[0.98] transition-transform">
                        Verificar e entrar
                    </button>
                </div>
            </form>
            
            <div class="mt-8 text-center">
                <p class="text-sm text-gray-500">Não recebeu o código?</p>
                <form action="{{ route('app.send_code') }}" method="POST" class="inline">
                    @csrf
                    <input type="hidden" name="phone" value="{{ $phone }}">
                    <button type="submit" class="text-black font-bold text-sm mt-2 hover:underline">Reenviar agora</button>
                </form>
            </div>
        </div>
    </div>
</x-client-layout>
