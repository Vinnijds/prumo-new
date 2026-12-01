@props(['variant' => 'info', 'title' => null])

@php
    $variants = [
        'info' => ['bg' => 'bg-brand/10', 'text' => 'text-brand-dark', 'border' => 'border-brand/50', 'iconText' => 'text-brand/70'],
        'success' => ['bg' => 'bg-green-50', 'text' => 'text-green-800', 'border' => 'border-green-400', 'iconText' => 'text-green-400'],
        'warning' => ['bg' => 'bg-yellow-50', 'text' => 'text-yellow-800', 'border' => 'border-yellow-400', 'iconText' => 'text-yellow-400'],
        'danger' => ['bg' => 'bg-red-50', 'text' => 'text-red-800', 'border' => 'border-red-400', 'iconText' => 'text-red-400'],
    ];

    $classes = $variants[$variant] ?? $variants['info'];
@endphp

<div class="border-l-4 p-4 {{ $classes['bg'] }} {{ $classes['border'] }}">
    <div class="flex">
        <div class="ml-3">
            @if($title)
                <h3 class="text-sm font-medium {{ $classes['text'] }}">{{ $title }}</h3>
            @endif
            <div class="text-sm {{ $classes['text'] }} {{ $title ? 'mt-2' : '' }}">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
