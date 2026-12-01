<x-app-layout>
    <x-settings-nav current="areas" />

    @php
        $input = 'w-full rounded-xl border-gray-200 focus:border-brand focus:ring-brand';
        $chip = fn (bool $active) => $active
            ? 'bg-brand text-white shadow-sm'
            : 'bg-gray-50 text-gray-600 hover:text-gray-900';
        $statesWhole = $groups->flatten()->filter->isWholeState()->pluck('state')->all();
    @endphp

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <section class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-6 md:p-8 border-b border-gray-50">
                <p class="text-sm text-gray-500">
                    @if ($total === 0)
                        Nenhuma área cadastrada: clientes de qualquer lugar podem solicitar visitas.
                    @else
                        Clientes só conseguem enviar solicitações para os municípios e estados abaixo.
                    @endif
                </p>

                @if ($states->isNotEmpty())
                    {{-- Filtro por estado --}}
                    <nav class="flex flex-wrap gap-2 mt-5" aria-label="Filtrar por estado">
                        <a href="{{ route('admin.service_areas.index') }}" @if (!$uf) aria-current="page" @endif
                           class="px-4 py-2 rounded-xl text-sm font-bold transition {{ $chip(!$uf) }}">
                            Todos <span class="ml-1 tabular-nums opacity-70">{{ $total }}</span>
                        </a>
                        @foreach ($states as $state)
                            <a href="{{ route('admin.service_areas.index', ['uf' => $state]) }}" @if ($uf === $state) aria-current="page" @endif
                               class="px-4 py-2 rounded-xl text-sm font-bold transition {{ $chip($uf === $state) }}">
                                {{ $state }} <span class="ml-1 tabular-nums opacity-70">{{ $counts[$state] }}</span>
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>

            @forelse ($groups as $state => $areas)
                <div class="px-6 md:px-8 py-5 border-b border-gray-50 last:border-0">
                    <h2 class="text-xs font-bold text-gray-400 mb-3">{{ $state }}</h2>
                    <ul class="divide-y divide-gray-50">
                        @foreach ($areas as $area)
                            <li class="flex items-center justify-between gap-4 py-3">
                                <span class="flex items-center gap-3 min-w-0">
                                    <span class="w-9 h-9 rounded-full flex items-center justify-center shrink-0 {{ $area->isWholeState() ? 'bg-brand text-white' : 'bg-brand/10 text-brand' }}" aria-hidden="true">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            @if ($area->isWholeState())
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"></path>
                                            @else
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            @endif
                                        </svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block font-bold text-gray-900 truncate">{{ $area->isWholeState() ? 'Todo o estado' : $area->city }}</span>
                                        @if ($area->isWholeState())
                                            <span class="block text-xs text-gray-500">Qualquer município de {{ $area->state }}</span>
                                        @endif
                                    </span>
                                </span>
                                <form method="POST" action="{{ route('admin.service_areas.destroy', $area) }}"
                                      data-confirm="Remover {{ $area->label }} da área de atendimento? Novas solicitações de lá deixam de ser aceitas." data-confirm-button="Remover">
                                    @csrf @method('DELETE')
                                    <button class="text-sm font-bold text-red-600 hover:underline" aria-label="Remover {{ $area->label }}">Remover</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="px-6 py-12">
                    <x-empty-state title="Atendendo qualquer lugar." description="Adicione um estado ou município para limitar de onde os clientes podem pedir visitas." />
                </div>
            @endforelse
        </section>

        {{-- Adicionar: estado inteiro ou um município (sugestões do IBGE para o estado escolhido) --}}
        <form method="POST" action="{{ route('admin.service_areas.store') }}" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 h-fit space-y-5"
              x-data="areaForm(@js(old('state', $uf ?? 'SP')), @js(old('scope', 'city')))">
            @csrf
            <h2 class="text-lg font-black text-gray-900">Adicionar área</h2>

            <div>
                <label for="state" class="block text-sm font-bold text-gray-700 mb-1">Estado (UF)</label>
                <select id="state" name="state" required x-model="state" @change="loadCities()" class="{{ $input }}">
                    @foreach (\App\Support\Address::STATES as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('state')" class="mt-1" />
            </div>

            <fieldset>
                <legend class="block text-sm font-bold text-gray-700 mb-2">Atender</legend>
                <div class="grid grid-cols-2 gap-2 p-1 bg-gray-100 rounded-xl">
                    <label class="cursor-pointer">
                        <input type="radio" name="scope" value="city" x-model="scope" class="peer sr-only">
                        <span class="block text-center py-2 rounded-lg text-sm font-bold text-gray-500 peer-checked:bg-brand peer-checked:text-white peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand">Um município</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="scope" value="state" x-model="scope" class="peer sr-only">
                        <span class="block text-center py-2 rounded-lg text-sm font-bold text-gray-500 peer-checked:bg-brand peer-checked:text-white peer-checked:shadow-sm peer-focus-visible:ring-2 peer-focus-visible:ring-brand">Estado inteiro</span>
                    </label>
                </div>
            </fieldset>

            <div x-show="scope === 'city'">
                <label for="city" class="block text-sm font-bold text-gray-700 mb-1">Município</label>
                <input type="text" id="city" name="city" maxlength="100" value="{{ old('city') }}" placeholder="Ex: Campinas" list="city-options" autocomplete="off"
                       :required="scope === 'city'" :disabled="scope !== 'city'" class="{{ $input }}">
                <datalist id="city-options">
                    <template x-for="name in cities" :key="name"><option :value="name"></option></template>
                </datalist>
                <p class="text-xs text-gray-500 mt-1" x-text="hint" aria-live="polite"></p>
                <x-input-error :messages="$errors->get('city')" class="mt-1" />
            </div>

            <p x-show="scope === 'state'" x-cloak class="text-sm text-gray-500">
                Clientes de qualquer município de <strong class="text-gray-900" x-text="state"></strong> poderão pedir visitas. Municípios já cadastrados nesse estado deixam de ser necessários e são removidos.
            </p>
            <x-input-error :messages="$errors->get('city_key')" class="mt-1" />

            @if ($statesWhole)
                <p x-show="scope === 'city' && @js($statesWhole).includes(state)" x-cloak class="text-xs font-bold text-yellow-800 bg-yellow-50 rounded-xl px-3 py-2">
                    Este estado já é atendido por inteiro.
                </p>
            @endif

            <button class="w-full px-4 py-2.5 rounded-xl bg-brand hover:bg-brand-dark text-white font-bold transition shadow-sm">Adicionar</button>
        </form>
    </div>

    <script>
        // Sugestões de municípios pela API pública do IBGE; se falhar, o campo continua livre.
        function areaForm(state, scope) {
            return {
                state, scope, cities: [], hint: '', cache: {},
                init() { this.loadCities(); },
                async loadCities() {
                    if (this.cache[this.state]) { this.cities = this.cache[this.state]; this.hint = ''; return; }
                    this.cities = [];
                    this.hint = 'Carregando municípios…';
                    try {
                        const response = await fetch(`https://servicodados.ibge.gov.br/api/v1/localidades/estados/${this.state}/municipios`);
                        if (!response.ok) throw new Error();
                        this.cache[this.state] = (await response.json()).map((city) => city.nome);
                        this.cities = this.cache[this.state];
                        this.hint = '';
                    } catch (e) {
                        this.hint = 'Não foi possível carregar a lista. Digite o nome do município.';
                    }
                },
            };
        }
    </script>
</x-app-layout>
