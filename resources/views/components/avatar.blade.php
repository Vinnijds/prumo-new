@props(['user', 'size' => 'w-10 h-10 text-sm'])
{{-- Foto do perfil; sem foto, as iniciais num círculo na cor da empresa --}}
@if ($user?->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="" {{ $attributes->merge(['class' => "$size rounded-full object-cover shrink-0 bg-gray-100"]) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => "$size rounded-full shrink-0 inline-flex items-center justify-center bg-brand/15 text-brand font-black"]) }}>{{ collect(explode(' ', trim($user?->name ?? '')))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('') ?: '?' }}</span>
@endif
