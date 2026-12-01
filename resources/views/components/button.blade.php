@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button'
])

@php
    $variants = [
        'primary' => 'bg-indigo-600 hover:bg-indigo-700 text-white border-transparent',
        'secondary' => 'bg-white hover:bg-gray-50 text-gray-700 border-gray-300',
        'danger' => 'bg-red-600 hover:bg-red-700 text-white border-transparent',
        'success' => 'bg-green-600 hover:bg-green-700 text-white border-transparent',
    ];

    $sizes = [
        'sm' => 'px-3 py-1.5 text-sm',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-6 py-3 text-base',
    ];

    $baseClasses = 'inline-flex items-center justify-center border font-medium rounded-md shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand disabled:opacity-50 disabled:cursor-not-allowed transition-colors duration-200';
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $sizeClass = $sizes[$size] ?? $sizes['md'];
@endphp

<button {{ $attributes->merge(['type' => $type, 'class' => "$baseClasses $variantClass $sizeClass"]) }}>
    {{ $slot }}
</button>
