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
        
        <!-- Alpine -->
    </head>
    <body class="font-sans antialiased bg-gray-100 flex justify-center">
        <!-- Mobile Container Wrapper -->
        <div class="w-full max-w-md min-h-screen bg-brand-light relative shadow-2xl flex flex-col overflow-hidden">
            <!-- Main Content -->
            <main class="flex-1 overflow-y-auto pb-24">
                {{ $slot }}
            </main>

            <!-- Bottom Navigation Bar -->
            <nav class="absolute bottom-0 w-full bg-white border-t border-gray-100 flex justify-around items-center h-20 px-6 rounded-t-[2.5rem] shadow-[0_-10px_40px_-10px_rgba(0,0,0,0.05)] z-50">
                <a href="{{ route('app.home') }}" class="{{ request()->routeIs('app.home') ? 'bg-brand/10 text-brand p-3 rounded-2xl' : 'text-gray-400 p-3 hover:text-gray-600' }} transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                </a>
                <a href="{{ route('app.booking.services') }}" class="{{ request()->routeIs('app.booking.*') ? 'bg-brand/10 text-brand p-3 rounded-2xl' : 'text-gray-400 p-3 hover:text-gray-600' }} transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                </a>
                <a href="{{ route('app.profile') }}" class="{{ request()->routeIs('app.profile*') ? 'bg-brand/10 text-brand p-3 rounded-2xl' : 'text-gray-400 p-3 hover:text-gray-600' }} transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                </a>
            </nav>
        </div>
        <x-mask-scripts />
    </body>
</html>
