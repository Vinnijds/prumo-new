{{--
    Cor de destaque da empresa (escolhida na Personalização) como variáveis CSS.
    As classes brand do Tailwind (bg-brand, text-brand, ring-brand…) leem estas variáveis.
--}}
@php
    $accent = \App\Support\Company::business()?->accentColor() ?? \App\Support\BrandPalette::DEFAULT;
    $vars = \App\Support\BrandPalette::cssVariables($accent);
@endphp
<meta name="theme-color" content="{{ $accent }}">
<style>:root{@foreach ($vars as $name => $value){{ $name }}:{{ $value }};@endforeach}</style>
