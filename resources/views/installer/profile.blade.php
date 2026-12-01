<x-client-layout showBottomNav="true">
    @php
        $user = auth()->user();
        $field = 'w-full px-4 py-3.5 bg-gray-50 border-0 rounded-2xl font-bold text-gray-900 placeholder:text-gray-400 placeholder:font-medium focus:ring-2 focus:ring-brand transition';
        $decimal = fn ($value, $places) => $value ? rtrim(rtrim(number_format((float) $value, $places, ',', ''), '0'), ',') : '';
        $kmVal = old('vehicle_km_per_liter', $decimal($user->vehicle_km_per_liter, 2));
        $priceVal = old('fuel_price_per_liter', $user->fuel_price_per_liter ? number_format((float) $user->fuel_price_per_liter, 2, ',', '') : '');
    @endphp

    <div class="px-5 pt-8 pb-28">
        <div class="flex items-start justify-between gap-3 mb-6">
            <div class="flex items-center gap-4 min-w-0">
                {{-- Foto: escolher abre o mesmo editor de enquadramento do logotipo; enviada ao clicar em Aplicar --}}
                <form method="POST" action="{{ route('app.professional.avatar.update') }}" enctype="multipart/form-data"
                      x-data="{ logoPreview: @js($user->avatar_url), logoFileName: '', logoError: '', sending: false }"
                      x-effect="if (logoFileName && !sending) { sending = true; $el.submit() }" class="shrink-0">
                    @csrf
                    <div x-data="logoCropper()" class="relative">
                        <label for="avatar" class="block cursor-pointer rounded-full focus-within:ring-2 focus-within:ring-brand" title="{{ $user->avatar ? 'Trocar foto' : 'Adicionar foto' }}">
                            <span class="sr-only">{{ $user->avatar ? 'Trocar foto' : 'Adicionar foto' }}</span>
                            <template x-if="logoPreview"><img :src="logoPreview" alt="" class="w-20 h-20 rounded-full object-cover bg-gray-100 ring-4 ring-white shadow-sm"></template>
                            <template x-if="!logoPreview"><x-avatar :user="$user" size="w-20 h-20 text-2xl" class="ring-4 ring-white shadow-sm" /></template>
                            {{-- Enviando a foto ajustada --}}
                            <span x-show="sending" x-cloak class="absolute inset-0 rounded-full bg-black/55 flex items-center justify-center" role="status">
                                <svg class="w-6 h-6 text-white animate-spin motion-reduce:animate-none" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-30"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                                <span class="sr-only">Enviando foto</span>
                            </span>
                            <span class="absolute -bottom-1 -right-1 w-8 h-8 rounded-full bg-brand text-white flex items-center justify-center ring-4 ring-white shadow-sm" aria-hidden="true">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.66-.9l.82-1.2A2 2 0 0110.07 4h3.86a2 2 0 011.66.9l.82 1.2a2 2 0 001.66.9H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                        </label>
                        <input type="file" id="avatar" name="avatar" x-ref="fileInput" class="sr-only" accept="image/jpeg,image/png,image/webp" @change="openFromFile($event)">
                        <p class="absolute top-full left-0 mt-1 w-48 text-xs font-bold text-red-600" x-show="logoError" x-text="logoError" role="alert"></p>
                        <x-image-crop-editor title="Ajustar foto" hint="Arraste para posicionar e use o zoom. O que fica dentro do círculo aparece junto ao seu nome." />
                    </div>
                </form>
                <div class="min-w-0">
                    <h1 class="text-2xl font-black text-gray-900 truncate">{{ $user->name }}</h1>
                    <p class="text-sm text-gray-500 truncate">{{ $user->email }}</p>
                    @if ($user->avatar)
                        <form method="POST" action="{{ route('app.professional.avatar.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="-ml-2 px-2 min-h-[44px] text-sm font-bold text-gray-500 underline hover:text-red-600 rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">Remover foto</button>
                        </form>
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('app.professional.logout') }}">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-full bg-red-50 hover:bg-red-100 text-red-600 font-bold text-sm transition">Sair</button>
            </form>
        </div>

        @if ($errors->has('avatar'))
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl mb-4 font-bold text-sm" role="alert">{{ $errors->first('avatar') }}</div>
        @endif

        <x-dark-mode-toggle :action="route('app.professional.dark_mode')" class="bg-white rounded-3xl border border-gray-100 shadow-sm px-5 py-2 mb-4" />

        <section class="bg-white rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm" aria-labelledby="vehicle-title"
                 x-data="{
                     km: @js($kmVal),
                     price: @js($priceVal),
                     num(v) { const n = parseFloat(String(v || '').replace(/\./g, '').replace(',', '.')); return Number.isFinite(n) && n > 0 ? n : null; },
                     get perKm() { const k = this.num(this.km), p = this.num(this.price); return k && p ? p / k : null; },
                     brl(v) { return v.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' }); }
                 }">
            <h2 id="vehicle-title" class="text-lg font-black text-gray-900">Seu veículo</h2>
            <p class="text-sm text-gray-500 mt-1">Usado para estimar o combustível de cada deslocamento. Altere quando mudar de carro ou o preço do combustível.</p>

            <form method="POST" action="{{ route('app.travel.vehicle') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="vehicle_km_per_liter" class="block text-sm font-bold text-gray-700 mb-2">Consumo médio (km/L)</label>
                        <input id="vehicle_km_per_liter" name="vehicle_km_per_liter" x-model="km" inputmode="decimal" required placeholder="Ex: 11,5"
                               value="{{ $kmVal }}" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('vehicle_km_per_liter')" class="mt-1" />
                    </div>
                    <div>
                        <label for="fuel_price_per_liter" class="block text-sm font-bold text-gray-700 mb-2">Combustível (R$/L)</label>
                        <input id="fuel_price_per_liter" name="fuel_price_per_liter" x-model="price" inputmode="decimal" required placeholder="Ex: 6,29"
                               value="{{ $priceVal }}" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('fuel_price_per_liter')" class="mt-1" />
                    </div>
                </div>

                {{-- Simulação instantânea do custo por km enquanto o instalador digita --}}
                <div x-show="perKm !== null" x-cloak class="rounded-2xl bg-brand/10 border border-brand/25 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <span class="font-bold text-gray-900">Custo estimado: <span class="text-brand" x-text="perKm ? brl(perKm) + ' / km' : ''"></span></span>
                    <span class="text-xs font-bold text-gray-600 tabular-nums" x-text="perKm ? '≈ ' + brl(perKm * 20) + ' a cada 20 km' : ''"></span>
                </div>

                <button class="w-full py-3.5 rounded-full bg-brand hover:bg-brand-dark text-white font-black shadow-sm transition">Salvar veículo</button>
            </form>
        </section>

        <section class="bg-white rounded-3xl p-5 sm:p-6 border border-gray-100 shadow-sm mt-4" aria-labelledby="display-title">
            <h2 id="display-title" class="text-lg font-black text-gray-900">Como ver o deslocamento</h2>
            <form method="POST" action="{{ route('app.travel.display') }}" class="mt-3 space-y-2.5">
                @csrf
                @method('PUT')
                @foreach (['one_way' => ['Ida', 'Só o trajeto até o cliente.'], 'round_trip' => ['Ida e volta', 'O percurso completo, com a volta calculada à parte.'], 'both' => ['Ambos', 'As duas estimativas, separadas.']] as $value => [$title, $hint])
                    <label class="flex items-start gap-3 p-3.5 rounded-2xl border-2 cursor-pointer border-gray-100 hover:border-brand/40 has-[:checked]:border-brand has-[:checked]:bg-brand-soft/35 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand transition">
                        <input type="radio" name="travel_display" value="{{ $value }}" @checked(($user->travel_display ?: 'one_way') === $value) class="mt-1 text-brand focus:ring-brand">
                        <span><span class="block font-bold text-gray-900">{{ $title }}</span><span class="block text-sm text-gray-500">{{ $hint }}</span></span>
                    </label>
                @endforeach
                <x-input-error :messages="$errors->get('travel_display')" />
                <button class="w-full py-3.5 rounded-full bg-gray-900 hover:bg-gray-800 text-white font-bold shadow-sm transition">Salvar preferência</button>
            </form>
        </section>

        <div class="mt-4">
            @include('partials.referral-code', ['generateRoute' => route('app.professional.referral.generate'), 'revokeRoute' => route('app.professional.referral.revoke')])
        </div>
    </div>
</x-client-layout>
