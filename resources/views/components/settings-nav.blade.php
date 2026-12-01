@props(['current'])
{{--
    Cabeçalho de Configurações com as abas (cada aba é uma página própria, então o endereço continua compartilhável).
    $current: general | hours | areas | branding
--}}
@php
    $tabs = [
        'general' => ['Geral', route('admin.settings.index'), 'Contato e regras de atendimento'],
        'hours' => ['Expediente', route('admin.workdays.edit'), 'Dias de trabalho'],
        'areas' => ['Área de atendimento', route('admin.service_areas.index'), 'Onde a empresa atende'],
        'branding' => ['Personalização', route('admin.branding.edit'), 'Nome, logotipo e cor'],
    ];
@endphp
<div class="mb-6">
    <h1 class="text-2xl font-black text-gray-900">Configurações</h1>
    <nav class="mt-4 -mx-4 px-4 overflow-x-auto" aria-label="Seções de configurações" style="scrollbar-width: none;">
        <ul class="flex gap-1 w-max border-b border-gray-200">
            @foreach ($tabs as $key => [$label, $url, $hint])
                @php($active = $key === $current)
                <li>
                    <a href="{{ $url }}" title="{{ $hint }}" @if ($active) aria-current="page" @endif
                       class="flex items-center min-h-[44px] px-4 -mb-px border-b-[3px] text-sm font-bold whitespace-nowrap transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand rounded-t-lg
                              {{ $active ? 'border-brand text-gray-900' : 'border-transparent text-gray-500 hover:text-gray-900 hover:border-gray-300' }}">
                        {{ $label }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
</div>
