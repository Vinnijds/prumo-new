@props([
    'value' => [],          // endereço inicial no formato de App\Support\Address::fromUser()
    'required' => true,
    'reference' => false,   // mostra "ponto de referência"
    'inputClass' => 'w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand',
    'labelClass' => 'block text-sm font-bold text-gray-700 mb-1',
])

{{--
    Endereço estruturado. Ao digitar o CEP, tenta preencher logradouro, bairro, município e UF pelo ViaCEP;
    se o serviço falhar ou não encontrar, nada é bloqueado: todos os campos continuam editáveis.
--}}
@php
    $v = fn ($key) => old($key, $value[$key] ?? '');
    $req = $required ? 'required' : '';
@endphp

<div x-data="addressFields()" class="grid grid-cols-1 sm:grid-cols-6 gap-4">
    <div class="sm:col-span-2">
        <label for="postal_code" class="{{ $labelClass }}">CEP</label>
        <input type="text" id="postal_code" name="postal_code" value="{{ $v('postal_code') }}" {{ $req }}
               inputmode="numeric" maxlength="9" placeholder="00000-000" autocomplete="postal-code"
               @input="maskCep($event)" @blur="lookup($event.target.value)" class="{{ $inputClass }}">
        <p class="text-xs mt-1" :class="cepError ? 'text-amber-600' : 'text-gray-500'" x-text="cepMessage" aria-live="polite"></p>
        <x-input-error :messages="$errors->get('postal_code')" class="mt-1" />
    </div>

    <div class="sm:col-span-4">
        <label for="street" class="{{ $labelClass }}">Logradouro</label>
        <input type="text" id="street" name="street" value="{{ $v('street') }}" {{ $req }} x-ref="street"
               autocomplete="address-line1" placeholder="Rua, avenida…" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('street')" class="mt-1" />
    </div>

    <div class="sm:col-span-2">
        <label for="number" class="{{ $labelClass }}">Número</label>
        <input type="text" id="number" name="number" value="{{ $v('number') }}" {{ $req }} x-ref="number"
               maxlength="20" placeholder="Ex: 120 ou S/N" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('number')" class="mt-1" />
    </div>

    <div class="sm:col-span-4">
        <label for="complement" class="{{ $labelClass }}">Complemento <span class="font-normal text-gray-500">(opcional)</span></label>
        <input type="text" id="complement" name="complement" value="{{ $v('complement') }}" maxlength="100"
               autocomplete="address-line2" placeholder="Apto, bloco, fundos…" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('complement')" class="mt-1" />
    </div>

    <div class="sm:col-span-2">
        <label for="district" class="{{ $labelClass }}">Bairro</label>
        <input type="text" id="district" name="district" value="{{ $v('district') }}" {{ $req }} x-ref="district"
               maxlength="100" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('district')" class="mt-1" />
    </div>

    <div class="sm:col-span-3">
        <label for="city" class="{{ $labelClass }}">Município</label>
        <input type="text" id="city" name="city" value="{{ $v('city') }}" {{ $req }} x-ref="city"
               maxlength="100" autocomplete="address-level2" class="{{ $inputClass }}">
        <x-input-error :messages="$errors->get('city')" class="mt-1" />
    </div>

    <div class="sm:col-span-1">
        <label for="state" class="{{ $labelClass }}">UF</label>
        <select id="state" name="state" {{ $req }} x-ref="state" autocomplete="address-level1" class="{{ $inputClass }}">
            <option value="">—</option>
            @foreach (\App\Support\Address::STATES as $uf)
                <option value="{{ $uf }}" @selected(strtoupper((string) $v('state')) === $uf)>{{ $uf }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('state')" class="mt-1" />
    </div>

    @if ($reference)
        <div class="sm:col-span-6">
            <label for="reference" class="{{ $labelClass }}">Ponto de referência <span class="font-normal text-gray-500">(opcional)</span></label>
            <input type="text" id="reference" name="reference" value="{{ $v('reference') }}" maxlength="255"
                   placeholder="Ex: portão azul, ao lado da padaria" class="{{ $inputClass }}">
            <x-input-error :messages="$errors->get('reference')" class="mt-1" />
        </div>
    @endif
</div>

@once
    <script>
        function addressFields() {
            return {
                cepMessage: 'Digite o CEP para preencher o endereço automaticamente.',
                cepError: false,
                maskCep(event) {
                    const digits = event.target.value.replace(/\D/g, '').slice(0, 8);
                    event.target.value = digits.length > 5 ? digits.slice(0, 5) + '-' + digits.slice(5) : digits;
                },
                async lookup(value) {
                    const cep = value.replace(/\D/g, '');
                    if (cep.length !== 8) return;
                    this.cepMessage = 'Buscando endereço…';
                    this.cepError = false;
                    try {
                        const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`);
                        const data = await response.json();
                        if (!response.ok || data.erro) throw new Error('não encontrado');
                        const fill = (ref, val) => { if (val && !this.$refs[ref].value) this.$refs[ref].value = val; };
                        fill('street', data.logradouro);
                        fill('district', data.bairro);
                        this.$refs.city.value = data.localidade || this.$refs.city.value;
                        this.$refs.state.value = data.uf || this.$refs.state.value;
                        this.cepMessage = 'Endereço preenchido. Confira e informe o número.';
                        this.$refs.number.focus();
                    } catch (e) {
                        this.cepError = true;
                        this.cepMessage = 'Não encontramos este CEP. Preencha o endereço manualmente.';
                    }
                },
            };
        }
    </script>
@endonce
