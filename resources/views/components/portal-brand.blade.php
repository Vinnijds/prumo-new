@props(['brand', 'href', 'area'])
<a class="portal-brand" href="{{ $href }}">
    @if ($brand->logoUrl)
        <img src="{{ $brand->logoUrl }}" alt="Logotipo de {{ $brand->name }}" class="brand-mark object-cover">
    @else
        <span class="brand-mark"><x-business-icon class="w-7 h-7" /></span>
    @endif
    <span class="min-w-0"><strong>{{ $brand->name }}</strong><small>{{ $area }}</small></span>
</a>
