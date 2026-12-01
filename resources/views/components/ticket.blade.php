@props(['day', 'hour', 'until' => null])
<article {{ $attributes->class('visit-ticket bg-white') }}>
    <div class="visit-date">
        <x-business-icon class="w-6 h-6" />
        <strong>{{ $hour }}</strong>
        <span>{{ $day }}</span>
    </div>
    <div class="p-5">
        @if ($until)<p class="text-xs font-semibold text-gray-500 mb-2">{{ $until }}</p>@endif
        <div class="text-sm leading-relaxed text-gray-600">{{ $slot }}</div>
    </div>
    @isset($actions)
        <div class="grid border-t border-gray-100 text-sm font-bold">{{ $actions }}</div>
    @endisset
</article>
