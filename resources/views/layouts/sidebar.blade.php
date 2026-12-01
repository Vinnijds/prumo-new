<aside id="admin-navigation" class="admin-sidebar" :class="{ 'drawer-open': sidebarOpen }">
    <div class="sidebar-brand">
        <x-portal-brand :brand="$brand" :href="route('dashboard')" area="Administração" />
        <button type="button" class="md:hidden icon-close" aria-label="Fechar menu" @click="sidebarOpen = false; $nextTick(() => $refs.menuToggle.focus())">×</button>
    </div>
    <nav aria-label="Menu principal" class="side-nav">
        @php
            $all = [
                ['route' => 'dashboard', 'label' => 'Início', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                ['route' => 'admin.clientes.index', 'label' => 'Clientes', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
                ['route' => 'admin.professionals.index', 'label' => 'Instaladores', 'icon' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                ['route' => 'admin.services.index', 'label' => 'Serviços', 'icon' => 'M13 10V3L4 14h7v7l9-11h-7z'],
                ['route' => 'admin.branding.edit', 'label' => 'Personalização', 'icon' => 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01'],
                ['route' => 'admin.settings.index', 'label' => 'Configurações', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z'],
                ['route' => 'admin.overview', 'label' => 'Visão geral', 'icon' => 'M4 5a1 1 0 011-1h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 5h16M9 4v16m6-16v16'],
                ['route' => 'admin.service_requests.index', 'label' => 'Solicitações', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                ['route' => 'admin.visits.index', 'label' => 'Agenda de visitas', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                ['route' => 'admin.service_areas.index', 'label' => 'Área de atendimento', 'icon' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z'],
            ];
            // Dias de trabalho, Área de atendimento e Personalização ficam como abas de Configurações
            $items = ['dashboard', 'admin.overview', 'admin.service_requests.index', 'admin.visits.index', 'admin.clientes.index', 'admin.professionals.index', 'admin.services.index', 'admin.settings.index'];
            $byRoute = collect($all)->keyBy('route');
            $navItems = collect($items)->map(fn ($r) => $byRoute[$r])->all();
        @endphp

        @foreach($navItems as $item)
            @php
                // Mapeamento dinâmico de requests com base na rota principal
                $isActive = request()->routeIs(preg_replace('/\.(index|edit)$/', '', $item['route']) . '*');
                if ($item['route'] === 'dashboard') {
                    $isActive = request()->routeIs('dashboard');
                }
                if ($item['route'] === 'admin.settings.index') {
                    $isActive = request()->routeIs('admin.settings.*', 'admin.workdays.*', 'admin.service_areas.*', 'admin.branding.*');
                }
            @endphp
            @if ($loop->first || $item['route'] === 'admin.clientes.index')
                <p class="nav-group">{{ $loop->first ? 'Operação' : 'Gestão' }}</p>
            @endif
            <a @if ($isActive) aria-current="page" @endif href="{{ route($item['route']) }}" 
               class="side-link">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}" />
                </svg>
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="sidebar-foot">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex w-full items-center px-4 py-3.5 text-sm font-medium text-gray-500 bg-gray-50 rounded-xl hover:bg-red-50 hover:text-red-600 transition-colors">
                <svg class="h-5 w-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                </svg>
                Sair
            </button>
        </form>
    </div>
</aside>
