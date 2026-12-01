<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => auth()->user()?->dark_mode])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        {{-- O tema escuro é o do próprio sistema (classe dark); o modo escuro forçado do navegador inverte a logo --}}
        <meta name="color-scheme" content="only light">

        <title>{{ $brand->name }}</title>
        <link rel="icon" href="{{ $brand->logoUrl ?? asset('favicon.svg') }}">

        <x-brand-style />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        
        <style>
            .no-scrollbar::-webkit-scrollbar { display: none; }
            .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        </style>
    </head>
    <body class="font-sans antialiased bg-brand-light text-gray-900" x-data="{ sidebarOpen: false }" @resize.window="if (window.innerWidth >= 768) sidebarOpen = false" @keydown.escape.window="if (sidebarOpen) { sidebarOpen = false; $nextTick(() => $refs.menuToggle.focus()) }">
        <div class="admin-shell">
            <button type="button" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false; $nextTick(() => $refs.menuToggle.focus())" class="drawer-scrim md:hidden" aria-label="Fechar menu"></button>
            <!-- Sidebar Desktop -->
            @include('layouts.sidebar')

            <!-- Main Content Area -->
            <div class="admin-workspace min-w-0" :inert="sidebarOpen">
                <!-- Topbar -->
                @include('layouts.topbar')

                <!-- Page Content -->
                <main class="admin-content">
                    {{-- Título padrão da página (slot "header") e link de voltar (slot "showBack") --}}
                    @isset($header)
                        <div class="mb-6">
                            @isset($showBack)
                                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}"
                                   class="inline-flex items-center gap-1 text-sm font-bold text-gray-500 hover:text-gray-900 mb-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
                                    Voltar
                                </a>
                            @endisset
                            <h1 class="text-2xl font-black text-gray-900">{{ $header }}</h1>
                        </div>
                    @endisset

                    <x-flash />

                    {{ $slot }}
                </main>
            </div>
        </div>
        <x-confirm-dialog />
        <x-mask-scripts />
    </body>
</html>
