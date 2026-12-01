@props(['showBottomNav' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => auth()->user()?->dark_mode])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        {{-- O tema escuro é o do próprio sistema (classe dark); o modo escuro forçado do navegador inverte a logo --}}
        <meta name="color-scheme" content="only light">

        <title>{{ $title ?? $brand->name }}</title>
        <link rel="icon" href="{{ $icon ?? $brand->logoUrl ?? asset('favicon.svg') }}">

        <x-brand-style />

        @vite(['resources/css/app.css', 'resources/js/app.js'])

    </head>
    <body class="font-sans antialiased bg-brand-light text-gray-900">
        @auth
            @php
                $professional = auth()->user()->isProfessional();
            @endphp
            <header class="portal-bar bg-white">
                <div class="portal-bar-inner">
                    <x-portal-brand :brand="$brand" :href="route($professional ? 'app.visits.index' : 'app.home')" :area="$professional ? 'Portal do instalador' : 'Portal do cliente'" />
                    @if ($showBottomNav)
                        @php
                            $navItems = $professional
                                ? [
                                    // Instalador: agenda de visitas e perfil (veículo)
                                    ['route' => 'app.visits.index', 'active' => ['app.visits.*', 'app.installer_schedule.*'], 'short' => 'Visitas', 'label' => 'Minhas visitas', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
                                    ['route' => 'app.open_requests.index', 'active' => 'app.open_requests.*', 'short' => 'Serviços', 'label' => 'Serviços sem instalador', 'icon' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z'],
                                    ['route' => 'app.professional.profile', 'active' => 'app.professional.profile', 'short' => 'Perfil', 'label' => 'Perfil e veículo', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                                ]
                                : [
                                    ['route' => 'app.home', 'active' => 'app.home', 'label' => 'Início', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                                    ['route' => 'app.service_requests.create', 'active' => 'app.service_requests.create', 'short' => 'Solicitar', 'label' => 'Solicitar visita técnica', 'icon' => 'M12 4v16m8-8H4'],
                                    ['route' => 'app.service_requests.index', 'active' => ['app.service_requests.index', 'app.service_requests.show'], 'short' => 'Solicitações', 'label' => 'Minhas solicitações', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01'],
                                    ['route' => 'app.profile', 'active' => 'app.profile*', 'label' => 'Perfil', 'icon' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
                                ];
                        @endphp
                    <nav class="portal-nav" aria-label="Navegação principal">
                        @foreach ($navItems as $item)
                            @php($isActive = request()->routeIs(...(array) $item['active']))
                            <a href="{{ route($item['route']) }}" aria-label="{{ $item['label'] }}" title="{{ $item['label'] }}" @if ($isActive) aria-current="page" @endif
                               class="portal-nav-link">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $item['icon'] }}"></path></svg>
                                <span>{{ $item['short'] ?? $item['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                    @endif
                    <a class="portal-account" aria-label="Abrir meu perfil" href="{{ route($professional ? 'app.professional.profile' : 'app.profile') }}">
                        <x-avatar :user="auth()->user()" size="w-9 h-9 text-xs" />
                        <span>{{ explode(' ', auth()->user()->name)[0] }}</span>
                    </a>
                </div>
            </header>
        @endauth
        <main @class([
            'portal-main' => auth()->check(),
            'portal-wide' => request()->routeIs('app.home', 'app.visits.index', 'app.service_requests.index'),
            'has-nav' => $showBottomNav,
            'auth-wrap' => auth()->guest(),
        ])>
                @if (session('error'))
                    {{-- Aviso geral (ex: sessão expirada ao enviar um formulário) --}}
                    <div class="mx-6 mt-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl font-bold text-sm" role="alert">{{ session('error') }}</div>
                @endif
                {{ $slot }}
        </main>
    </body>
</html>
