@props(['title', 'detail', 'action', 'href'])
<header class="portal-hero">
    <div class="hero-copy">
        <time class="hero-date" datetime="{{ now()->toDateString() }}">{{ now()->translatedFormat('l, d \d\e F') }}</time>
        <h1>{{ $title }}</h1>
        <p>{{ $detail }}</p>
        <a class="hero-action" href="{{ $href }}">{{ $action }} <span class="link-arrow" aria-hidden="true"></span></a>
    </div>
</header>
