<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        {{-- Só tema claro: impede o modo escuro forçado do navegador (que inverte a logo e outras imagens) --}}
        <meta name="color-scheme" content="only light">

        <title>{{ $brand->name }}</title>
        <link rel="icon" href="{{ $brand->logoUrl ?? asset('favicon.svg') }}">

        <x-brand-style />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-white">
        {{ $slot }}
    </body>
</html>
