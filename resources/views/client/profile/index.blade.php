<x-client-layout showBottomNav="true">
    @php($business = \App\Support\Company::business())
    <div class="px-6 pt-12 pb-24 min-h-screen bg-brand-light">
        <!-- Header / Perfil -->
        <div class="flex flex-col items-center mb-10">
            <div class="w-24 h-24 bg-gray-200 rounded-full flex items-center justify-center text-4xl font-bold text-gray-400 mb-4 shadow-sm border-4 border-white">
                {{ substr(auth()->user()->name, 0, 1) }}
            </div>
            <h1 class="text-2xl font-black text-gray-900">{{ auth()->user()->name }}</h1>
            <p class="text-sm font-bold text-gray-500 mt-1">{{ \App\Support\Phone::format(auth()->user()->phone) }}</p>
            @if ($business)
                <p class="mt-3 inline-flex items-center gap-2 text-xs font-bold text-gray-500 bg-white border border-gray-100 rounded-full px-3 py-1.5 shadow-sm">
                    <x-business-icon :type="$business->type" class="w-4 h-4" />
                    Cliente de {{ $business->name }}
                </p>
            @endif
        </div>

        @if(session('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-xl mb-6 font-bold text-sm text-center">
                {{ session('success') }}
            </div>
        @endif

        <!-- Menu de Opções -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <a href="{{ route('app.profile.edit') }}" class="flex items-center justify-between p-5 border-b border-gray-100 hover:bg-gray-50 transition active:bg-gray-100">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 bg-brand/10 text-brand rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"></path></svg>
                    </div>
                    <span class="font-bold text-gray-900">Editar perfil</span>
                </div>
                <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>
            
            <a href="{{ route('app.service_requests.index') }}" class="flex items-center justify-between p-5 border-b border-gray-100 hover:bg-gray-50 transition active:bg-gray-100">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 bg-green-50 text-green-600 rounded-full flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                    <span class="font-bold text-gray-900">Minhas solicitações</span>
                </div>
                <svg class="w-5 h-5 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
            </a>

            <x-dark-mode-toggle :action="route('app.dark_mode')" class="px-5 py-3 border-b border-gray-100" />

            <!-- Sair -->
            <form method="POST" action="{{ route('app.logout') }}" class="block">
                @csrf
                <button type="submit" class="w-full flex items-center justify-between p-5 hover:bg-gray-50 transition active:bg-gray-100 text-left">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 bg-red-50 text-red-600 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                        </div>
                        <span class="font-bold text-red-600">Sair da Conta</span>
                    </div>
                </button>
            </form>
        </div>
    </div>
</x-client-layout>

