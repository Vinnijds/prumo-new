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
        <link rel="manifest" href="{{ route('manifest') }}">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="{{ $brand->name }}">

        <x-brand-style />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-white">
        {{ $slot }}
    </body>
</html>
