{{--
    Resultado da calculadora de deslocamento num card (dentro do x-data travelPanel).
    Parâmetros: $key (único na página), $url (rota da estimativa deste cartão), $ref (v{id} visita ou r{id} solicitação,
    usado no cálculo de todos os cartões de uma vez).
--}}
<div data-travel-url="{{ $url }}" data-travel-ref="{{ $ref }}" data-key="{{ $key }}">
    <template x-if="results['{{ $key }}'] && results['{{ $key }}'].error">
        <p class="mt-3 text-sm font-bold text-gray-500 bg-gray-50 rounded-xl px-3 py-2" x-text="results['{{ $key }}'].error"></p>
    </template>
    <template x-if="results['{{ $key }}'] && !results['{{ $key }}'].error">
        <div class="mt-3 text-sm font-bold text-gray-900 bg-gray-50 rounded-xl px-3 py-2 space-y-1">
            <template x-for="leg in legs(results['{{ $key }}'])" :key="leg.label">
                <p>
                    <span class="text-gray-500" x-text="leg.label + ': '"></span>
                    <span x-text="(results['{{ $key }}'].straight_line ? '~' : '') + format(leg.km, 1) + ' km'"></span>
                    <span x-show="leg.liters !== null" x-text="' · ' + format(leg.liters, 1) + ' L · R$ ' + format(leg.cost ?? 0, 2)"></span>
                </p>
            </template>
            {{-- Pelas ruas: mostra também a linha reta como referência (pedido do cliente) --}}
            <p x-show="!results['{{ $key }}'].straight_line" class="font-medium text-gray-500"
               x-text="'Em linha reta: ' + format(results['{{ $key }}'].straight_km, 1) + ' km (ida)'"></p>
            <p class="font-medium" :class="results['{{ $key }}'].straight_line ? 'text-amber-700' : 'text-gray-500'"
               x-text="results['{{ $key }}'].straight_line ? 'Em linha reta: impreciso, o caminho real é maior.' : 'Estimado pelas ruas.'"></p>
        </div>
    </template>
</div>
