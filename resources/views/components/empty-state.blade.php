@props(['title', 'description' => null, 'icon' => null])

<div class="text-center p-12 bg-white rounded-lg border-2 border-dashed border-gray-300">
    @if($icon)
        <div class="mx-auto h-12 w-12 text-gray-400 mb-4 flex items-center justify-center">
            {!! $icon !!}
        </div>
    @else
        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m-9 1V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z" />
        </svg>
    @endif
    
    <h3 class="mt-2 text-sm font-medium text-gray-900">{{ $title }}</h3>
    
    @if($description)
        <p class="mt-1 text-sm text-gray-500">{{ $description }}</p>
    @endif

    <div class="mt-6">
        {{ $slot }}
    </div>
</div>
