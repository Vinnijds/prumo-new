@props([
    'value' => [],              // endereço inicial (formato de App\Support\Address::fromUser())
    'lat' => null,              // ponto já salvo no mapa
    'lng' => null,
    'variant' => 'app',         // app (celular, botões grandes) | admin (painel no computador, controle segmentado)
    'gps' => null,              // oferece "Minha localização" (padrão: só no app)
    'reverseUrl',               // rota que devolve o endereço de um ponto (latitude/longitude)
    'savedLabel' => 'Endereço do seu cadastro',
    'changeLabel' => null,      // botão do resumo (padrão: "Outro local" no app, "Alterar" no painel)
    'gpsHint' => null,          // aviso abaixo das opções (ex: usar a localização só no local)
    'mapHint' => 'Arraste o pino (ou clique no mapa) até o local.',
    'reference' => false,
    'required' => true,
    'saveCheckbox' => false,    // "Salvar este endereço no meu cadastro"
    'inputClass' => null,
    'labelClass' => null,
])
{{--
    Endereço por localização atual, pino no mapa ou digitação. O formulário de CEP fica escondido até uma escolha;
    ponto escolhido = endereço pré-preenchido para conferir. Com endereço já salvo, mostra só o resumo.
    Envia os campos de App\Support\Address mais latitude/longitude. JS: resources/js/address-chooser.js.
--}}
@php
    $admin = $variant === 'admin';
    $gps ??= !$admin;
    $hasSaved = filled($value['street'] ?? null) && filled($value['city'] ?? null);
    $addressErrors = collect(['postal_code', 'street', 'number', 'complement', 'district', 'city', 'state', 'reference', 'latitude', 'longitude'])->contains(fn ($key) => $errors->has($key));
    // Painel sem endereço: formulário já aberto (no computador digitar é o mais comum; o mapa fica a um clique)
    $startOpen = $addressErrors || old('street') !== null || ($admin && !$hasSaved);
    $changeLabel ??= $admin ? 'Alterar' : 'Outro local';
    $startLat = old('latitude', $lat);
    $startLng = old('longitude', $lng);
    $options = array_filter([
        'gps' => $gps ? ['Minha localização', 'locate()', 'M12 2v3m0 14v3M2 12h3m14 0h3M12 5a7 7 0 100 14 7 7 0 000-14zm0 4a3 3 0 100 6 3 3 0 000-6z', true] : null,
        'map' => ['Marcar no mapa', 'openMap()', 'M12 21s-7-6.2-7-11a7 7 0 1114 0c0 4.8-7 11-7 11z', false],
        'typed' => ['Digitar endereço', 'type()', 'M4 7h16M4 12h10M4 17h7', false],
    ]);
@endphp
<div x-data="addressChooser({
        open: @js($startOpen),
        saved: @js($hasSaved && !$startOpen),
        lat: @js($startLat),
        lng: @js($startLng),
        reverseUrl: @js($reverseUrl),
    })" {{ $attributes->merge(['class' => 'space-y-4']) }}>
    <input type="hidden" name="latitude" :value="lat ?? ''">
    <input type="hidden" name="longitude" :value="lng ?? ''">

    {{-- Endereço já salvo: só o resumo --}}
    <div x-show="saved" class="flex items-start justify-between gap-3 border-2 border-brand {{ $admin ? 'rounded-xl p-4' : 'bg-white rounded-2xl p-4' }}">
        <div class="min-w-0">
            <p class="text-xs font-bold text-gray-500">{{ $savedLabel }}</p>
            <p class="font-bold text-gray-900 truncate">{{ trim(($value['street'] ?? '') . ', ' . ($value['number'] ?? ''), ', ') }}</p>
            <p class="text-sm text-gray-500 truncate">
                {{ trim(($value['district'] ?? '') . ' · ' . ($value['city'] ?? '') . '/' . ($value['state'] ?? ''), ' ·/') }}
                <span x-show="lat !== null"> · ponto marcado no mapa</span>
            </p>
        </div>
        <button type="button" @click="saved = false"
                class="shrink-0 {{ $admin ? 'px-4 py-2 rounded-lg border border-gray-300 text-sm font-bold text-gray-700 hover:bg-gray-50' : 'min-h-[44px] px-2 text-sm font-bold text-gray-500 underline' }}">{{ $changeLabel }}</button>
    </div>

    <div x-show="!saved" class="space-y-3">
        @if ($admin)
            {{-- Painel no computador: controle segmentado --}}
            <div class="inline-flex flex-wrap gap-1 p-1 rounded-xl bg-gray-100" role="group" aria-label="Como informar o endereço">
                @foreach ($options as $key => [$text, $action, $icon])
                    <button type="button" @click="{{ $action }}" :disabled="busy" :aria-pressed="choice === '{{ $key }}'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold transition disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                            :class="choice === '{{ $key }}' ? 'bg-white text-gray-900 shadow-sm' : 'text-gray-500 hover:text-gray-900'">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $text }}
                    </button>
                @endforeach
            </div>
        @else
            <div class="grid grid-cols-{{ count($options) }} gap-2" role="group" aria-label="Como informar o local">
                @foreach ($options as $key => [$text, $action, $icon])
                    <button type="button" @click="{{ $action }}" :disabled="busy" :aria-pressed="choice === '{{ $key }}'"
                            class="min-h-[64px] px-2 rounded-2xl border-2 text-sm font-bold flex flex-col items-center justify-center gap-1 transition disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand"
                            :class="choice === '{{ $key }}' ? 'border-brand bg-brand/10 text-gray-900' : 'border-gray-100 bg-white text-gray-900'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                        {{ $text }}
                    </button>
                @endforeach
            </div>
        @endif
        @if ($gpsHint && $gps)
            <p class="text-xs text-gray-500">{{ $gpsHint }}</p>
        @endif

        <div x-show="mapOpen" x-cloak>
            <p class="text-xs font-bold text-gray-500 mb-2">{{ $mapHint }}</p>
            <div x-ref="map" class="{{ $admin ? 'h-80 lg:h-96 rounded-xl' : 'h-72 rounded-2xl' }} w-full overflow-hidden bg-gray-100 z-0" role="application" aria-label="Mapa para marcar o local"></div>
            <div class="mt-2 flex gap-2 {{ $admin ? 'justify-end' : '' }}">
                <button type="button" @click="mapOpen = false" class="{{ $admin ? 'order-1 px-4 py-2 rounded-lg border border-gray-300 text-sm font-bold text-gray-700 hover:bg-gray-50' : 'order-2 min-h-[44px] px-4 rounded-xl bg-gray-100 text-gray-900 font-bold text-sm' }}">Fechar mapa</button>
                <button type="button" @click="usePin()" class="{{ $admin ? 'order-2 px-4 py-2 rounded-lg bg-brand hover:bg-brand-dark text-white text-sm font-bold' : 'order-1 flex-1 min-h-[44px] rounded-xl bg-brand text-white font-bold text-sm' }}">Usar este ponto</button>
            </div>
        </div>

        <p x-show="message" x-cloak x-text="message" class="text-sm font-bold text-gray-600" role="status" aria-live="polite"></p>
        {{-- Ponto guardado: sempre visível, com como tirar --}}
        <div x-show="lat !== null && !mapOpen" x-cloak class="flex items-center justify-between gap-3 text-sm border-l-4 border-brand pl-3">
            <span class="font-bold text-gray-900">Ponto marcado no mapa</span>
            <button type="button" @click="lat = lng = null; source = null; message = ''" class="{{ $admin ? 'px-2 py-1' : 'min-h-[44px] px-2' }} font-bold text-gray-500 underline hover:text-red-600">Remover ponto</button>
        </div>
        <x-input-error :messages="$errors->get('latitude')" />

        {{-- Formulário: aberto ao digitar, ou preenchido a partir do ponto para conferir --}}
        <div x-ref="form" x-show="open" x-cloak class="space-y-4 pt-1">
            <x-address-fields :value="$value" :reference="$reference" :required="$required"
                :input-class="$inputClass ?? 'w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand'"
                :label-class="$labelClass ?? 'block text-sm font-bold text-gray-700 mb-1'" />
            @if ($saveCheckbox)
                <label class="flex items-center gap-3 text-sm font-bold text-gray-700 pt-2">
                    <input type="checkbox" name="save_address" value="1" @checked(old('save_address')) class="w-5 h-5 rounded-md border-gray-300 text-black focus:ring-black">
                    Salvar este endereço no meu cadastro
                </label>
            @endif
        </div>
    </div>
</div>
