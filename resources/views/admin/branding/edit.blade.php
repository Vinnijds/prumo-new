<x-app-layout>
    <div>
        <div class="pb-10">
            <x-settings-nav current="branding" />
            <p class="text-sm text-gray-500 -mt-2 mb-6">Como a empresa aparece no site e nos painéis: nome público, logotipo e cor.</p>

            @if ($errors->any())
                <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl relative" role="alert">
                    <span class="block sm:inline">Revise os campos destacados antes de salvar.</span>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.branding.update') }}" enctype="multipart/form-data"
                  x-data="brandingForm({ logoUrl: @js($business->logo_url) })">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Card 1: Nome público -->
                        <div class="bg-white rounded-2xl shadow-sm p-6 md:p-8">
                            <h2 class="text-lg font-black text-gray-900">Nome público</h2>
                            <p class="text-sm text-gray-500 mt-1 mb-6">Exibido no site da empresa, no título das abas, no app e no painel.</p>

                            <label for="name" class="block text-sm font-bold text-gray-700 mb-2">Nome exibido aos clientes</label>
                            <input type="text" id="name" name="name" maxlength="100" required
                                   value="{{ old('name', $business->name) }}"
                                   class="w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand">
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>
                    </div>

                    <div class="space-y-6">
                    <!-- Card 3: Logotipo -->
                    <div class="bg-white rounded-2xl shadow-sm p-6 md:p-8 h-fit">
                        <h2 class="text-lg font-black text-gray-900">Logotipo</h2>
                        <p class="text-sm text-gray-500 mt-1 mb-6">JPG, PNG ou WEBP. Depois de escolher, você ajusta o enquadramento.</p>

                        <div class="flex flex-col items-center text-center" x-data="logoCropper()">
                            <!-- Prévia: fundo branco com logo (como aparece no menu, na página pública e no login) -->
                            <div class="h-28 w-28 rounded-full overflow-hidden ring-4 ring-gray-100 shadow-sm flex items-center justify-center mb-5 manter-claro"
                                 :class="logoPreview ? 'bg-white' : 'bg-gray-900'">
                                <img x-show="logoPreview" :src="logoPreview" alt="Prévia do logotipo" class="h-full w-full object-cover">
                                <x-business-icon x-show="!logoPreview" class="w-12 h-12 text-white" />
                            </div>

                            <label for="logo" class="inline-block bg-white border border-gray-300 hover:bg-gray-50 text-gray-900 font-bold py-2.5 px-5 rounded-xl transition shadow-sm cursor-pointer">
                                {{ $business?->logo_url ? 'Substituir logotipo' : 'Escolher logotipo' }}
                            </label>
                            <input type="file" id="logo" name="logo" x-ref="fileInput" class="hidden" accept="image/jpeg,image/png,image/webp" @change="openFromFile($event)">

                            <button type="button" x-show="logoPreview" @click="openFromUrl(logoPreview)"
                                    class="mt-3 inline-flex items-center gap-1 text-sm font-bold text-brand hover:underline">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path></svg>
                                Ajustar enquadramento
                            </button>

                            <p class="text-xs text-gray-500 mt-3 break-all" x-show="logoFileName" x-text="'Selecionado: ' + logoFileName + ' (salvo ao clicar em Salvar)'"></p>
                            <p class="text-xs text-red-600 mt-3" x-show="logoError" x-text="logoError"></p>
                            @unless ($business?->logo_url)
                                <p class="text-xs text-gray-500 mt-3" x-show="!logoFileName">Sem logotipo cadastrado: é usado o ícone padrão.</p>
                            @endunless
                            <x-input-error :messages="$errors->get('logo')" class="mt-2" />

                            <x-image-crop-editor title="Ajustar logotipo" hint="Arraste para posicionar e use o zoom. O que fica dentro do círculo é o que os clientes veem." />
                        </div>
                    </div>

                        {{-- Preferência de quem está logado: salva na hora, sem o botão Salvar personalização --}}
                        <section class="bg-white rounded-2xl shadow-sm p-6 md:p-8" aria-labelledby="painel-aparencia">
                            <h2 id="painel-aparencia" class="text-lg font-black text-gray-900">Aparência do painel</h2>
                            <p class="text-sm text-gray-500 mt-1 mb-4">Vale só para você. Não muda o que os clientes nem a equipe veem.</p>
                            <x-dark-mode-toggle :action="route('admin.dark_mode')" form="dark-mode-form" />
                        </section>
                    </div>
                    <!-- Card: Cor da empresa (botões, destaques e calendário) -->
                    @php
                        $currentColor = old('brand_color', $business->brand_color ? strtoupper($business->brand_color) : '');
                        $defaultColor = \App\Support\BrandPalette::DEFAULT;
                    @endphp
                    <div class="bg-white rounded-2xl shadow-sm p-6 md:p-8 h-fit lg:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-x-10"
                         x-data="{ color: @js($currentColor), fallback: @js($defaultColor), get shown() { return /^#[0-9A-Fa-f]{6}$/.test(this.color) ? this.color : this.fallback } }">
                        <div>
                        <h2 class="text-lg font-black text-gray-900">Cor da empresa</h2>
                        <p class="text-sm text-gray-500 mt-1 mb-6">Usada nos botões, destaques e no calendário de visitas. O texto sobre ela fica branco ou escuro, o que for mais legível.</p>

                        <input type="hidden" name="brand_color" :value="color">
                        <fieldset>
                            <legend class="sr-only">Sugestões de cor</legend>
                            <div class="grid grid-cols-4 gap-3">
                                @foreach (\App\Support\BrandPalette::PRESETS as $hex => $label)
                                    <button type="button" @click="color = @js($hex)" :aria-pressed="shown === @js($hex)" title="{{ $label }}"
                                            class="group flex flex-col items-center gap-1.5 text-xs font-bold text-gray-600 focus:outline-none">
                                        <span class="w-11 h-11 rounded-full ring-offset-2 ring-offset-transparent transition group-focus-visible:ring-2 group-focus-visible:ring-gray-400"
                                              :class="shown === @js($hex) ? 'ring-4 ring-gray-300' : ''" style="background-color: {{ $hex }}"></span>
                                        {{ $label }}
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="flex items-center gap-3 mt-6">
                            <label for="brand_color_picker" class="text-sm font-bold text-gray-700">Outra cor</label>
                            <input type="color" id="brand_color_picker" :value="shown" @input="color = $event.target.value.toUpperCase()"
                                   class="h-10 w-14 rounded-lg border border-gray-300 cursor-pointer bg-transparent">
                            <span class="font-mono text-sm text-gray-600" x-text="shown"></span>
                            <button type="button" x-show="color" @click="color = ''" class="ml-auto text-sm font-bold text-gray-500 hover:underline">Usar a padrão</button>
                        </div>
                        <x-input-error :messages="$errors->get('brand_color')" class="mt-2" />
                        </div>

                        <!-- Prévia ao vivo -->
                        <div class="self-center">
                        <p class="text-sm font-bold text-gray-700 mt-6 md:mt-0 mb-3">Como fica para o cliente</p>
                        <div class="rounded-xl p-5 flex flex-wrap items-center gap-5 manter-claro" style="background-color:#F2F4F1">
                            <div class="rounded-lg border-l-4 px-4 py-3 manter-claro" style="background:#fff" :style="{ borderColor: shown }">
                                <p class="text-xs font-semibold" :style="{ color: shown }">Próxima visita</p>
                                <p class="font-display font-extrabold text-5xl leading-none" style="color:#14212B">24/10</p>
                            </div>
                            <span class="px-4 py-2 rounded-xl font-bold text-sm" :style="{ backgroundColor: shown, color: textOn(shown) }">Solicitar visita</span>
                        </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end mt-6">
                    <button type="submit" class="bg-brand hover:bg-brand-dark text-white font-bold py-2.5 px-6 rounded-xl transition shadow-sm">
                        Salvar personalização
                    </button>
                </div>
            </form>

            {{-- Modo escuro: o botão fica abaixo do logotipo, mas envia por este formulário (não pelo da empresa) --}}
            <x-dark-mode-toggle.form id="dark-mode-form" :action="route('admin.dark_mode')" />
        </div>
    </div>

    <script>
        function brandingForm(config) {
            return {
                logoPreview: config.logoUrl || null,
                logoFileName: '',
                logoError: '',
            };
        }
    </script>
    <script>
        function textOn(hex) {
            const lum = (h) => {
                const c = [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16) / 255)
                    .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4));
                return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
            };
            const l = lum(hex);
            return 1.05 / (l + 0.05) >= (l + 0.05) / (lum('#14212B') + 0.05) ? '#FFFFFF' : '#14212B';
        }
    </script>
</x-app-layout>
