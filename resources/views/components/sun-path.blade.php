{{--
    Caminho do sol: arco do nascente ao poente, na cor da empresa. O sol sobe ao meio-dia uma vez ao abrir a
    página (parado se o sistema pedir menos movimento). Apoie a base do desenho numa linha de horizonte.
--}}
<style>
    .sunpath-sun { transform-box: view-box; transform-origin: 300px 300px; animation: sunrise 2.4s cubic-bezier(.22, .8, .3, 1) both; }
    .sunpath-trail { stroke-dasharray: 754; animation: trail 2.4s cubic-bezier(.22, .8, .3, 1) both; }
    @keyframes sunrise { from { transform: rotate(-78deg); } to { transform: rotate(0deg); } }
    @keyframes trail { from { stroke-dashoffset: 754; } to { stroke-dashoffset: 377; } }
    @media (prefers-reduced-motion: reduce) {
        .sunpath-sun, .sunpath-trail { animation: none; }
        .sunpath-trail { stroke-dashoffset: 377; }
    }
</style>
<svg viewBox="0 0 600 300" {{ $attributes->merge(['class' => 'block w-full h-auto']) }} style="color: rgb(var(--brand-rgb))" fill="none" aria-hidden="true">
    <path d="M60 300 A240 240 0 0 1 540 300" stroke="#14212B" stroke-opacity=".18" stroke-width="2" stroke-dasharray="2 10" stroke-linecap="round" />
    <path class="sunpath-trail" d="M60 300 A240 240 0 0 1 540 300" stroke="currentColor" stroke-width="4" stroke-linecap="round" />
    <g class="sunpath-sun">
        <circle cx="300" cy="60" r="30" fill="currentColor" />
        <path stroke="currentColor" stroke-width="4" stroke-linecap="round" d="M300 18v-10M300 102v10M258 60h-10M342 60h10M270 30l-7-7M330 90l7 7M330 30l7-7M270 90l-7 7" />
    </g>
</svg>
