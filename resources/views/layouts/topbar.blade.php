<header class="admin-topbar">
    <!-- Left: Mobile Menu + Search -->
    <div class="flex items-center gap-3 min-w-0">
        <button x-ref="menuToggle" aria-label="Abrir menu" aria-controls="admin-navigation" :aria-expanded="sidebarOpen" @click="sidebarOpen = !sidebarOpen; $nextTick(() => document.querySelector('#admin-navigation button').focus())" class="md:hidden text-gray-500 hover:text-gray-900 bg-white p-2 rounded-full shadow-sm">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <span class="topbar-location"><x-business-icon class="w-4 h-4" /> <span>Painel</span> <b aria-hidden="true">/</b> <strong>{{ $header ?? (request()->routeIs('dashboard') ? 'Início' : (request()->routeIs('admin.services.*') ? 'Serviços' : 'Configurações')) }}</strong></span>
    </div>
    <div class="ml-auto flex items-center">
        <!-- Search Bar: busca clientes por nome ou telefone -->
        <form method="GET" action="{{ route('admin.clientes.index') }}" class="hidden lg:flex relative w-52 xl:w-64">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
            <input type="text" name="search" value="{{ request()->routeIs('admin.clientes.*') ? request('search') : '' }}" class="block w-full pl-11 pr-4 py-3 border-0 bg-white rounded-full text-sm placeholder-gray-400 focus:ring-2 focus:ring-brand shadow-sm transition" aria-label="Pesquisar clientes" placeholder="Pesquisar clientes…">
        </form>
    </div>

    <!-- Right: Profile Dropdown -->
    <div class="flex items-center ml-4">
        <div x-data="{ open: false }" class="relative" @keydown.escape.window="open = false">
            <button aria-label="Menu do perfil" :aria-expanded="open" @click="open = !open" @click.away="open = false" class="flex items-center gap-3 bg-white pl-2 pr-4 py-1 rounded-full shadow-sm border border-gray-100 hover:bg-gray-50 transition">
                <span class="h-10 w-10 rounded-full bg-brand text-white text-sm font-bold flex items-center justify-center border-2 border-white shadow-sm" aria-hidden="true">{{ collect(explode(" ", trim(auth()->user()->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode("") }}</span>
                <div class="hidden md:block text-left">
                    <p class="text-sm font-bold text-gray-700">{{ explode(' ', auth()->user()->name)[0] }}</p>
                </div>
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </button>
            
            <div x-show="open" 
                 x-transition:enter="transition ease-out duration-100" 
                 x-transition:enter-start="transform opacity-0 scale-95" 
                 x-transition:enter-end="transform opacity-100 scale-100" 
                 x-transition:leave="transition ease-in duration-75" 
                 x-transition:leave-start="transform opacity-100 scale-100" 
                 x-transition:leave-end="transform opacity-0 scale-95" 
                 class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-gray-100 py-1 z-50"
                 x-cloak>
                 
                 <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Meu perfil</a>
                 
                 <form method="POST" action="{{ route('logout') }}">
                     @csrf
                     <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50">Sair</button>
                 </form>
            </div>
        </div>
    </div>
</header>
