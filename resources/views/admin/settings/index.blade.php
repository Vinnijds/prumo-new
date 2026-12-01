<x-app-layout>
    <x-settings-nav current="general" />

    <div class="max-w-3xl">
        <form action="{{ route('admin.settings.update') }}" method="POST" class="bg-white rounded-2xl shadow-sm p-6 md:p-8 space-y-6">
            @csrf

            <div>
                <h2 class="text-lg font-black text-gray-900">Contato</h2>
                <p class="text-sm text-gray-500 mt-1">Dados institucionais da empresa.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="block text-sm font-bold text-gray-700 mb-2">Telefone</label>
                    <input type="tel" id="phone" name="phone" data-mask="phone" value="{{ old('phone', $business->phone) }}"
                           class="w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand">
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
                <div>
                    <label for="email" class="block text-sm font-bold text-gray-700 mb-2">E-mail</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $business->email) }}"
                           class="w-full rounded-xl border-gray-300 focus:border-brand focus:ring-brand">
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div class="sm:col-span-2">
                    <p class="block text-sm font-bold text-gray-700 mb-2">Endereço</p>
                    @if ($business->address && !$business->street)
                        {{-- Endereço antigo (texto livre): informe de novo pelos campos para ter o ponto no mapa --}}
                        <p class="text-sm text-gray-500 mb-3">Atual: {{ $business->address }}. Informe de novo abaixo para separar os campos e marcar no mapa.</p>
                    @endif
                    <x-address-chooser variant="admin" :required="false" saved-label="Endereço da empresa"
                        :value="\App\Support\Address::fromBusiness($business)" :lat="$business->latitude" :lng="$business->longitude"
                        :reverse-url="route('admin.address_from_point')" map-hint="Arraste o pino (ou clique no mapa) até a sede da empresa." />
                </div>
            </div>

            @if ($fields)
                <div class="pt-6 border-t border-gray-100">
                    <h2 class="text-lg font-black text-gray-900">Regras de atendimento</h2>
                </div>

                @foreach ($fields as $key => $field)
                    <div>
                        @if (($field['type'] ?? null) === 'boolean')
                            <input type="hidden" name="{{ $key }}" value="0">
                            <label class="flex items-center gap-3 text-sm font-bold text-gray-700">
                                <input type="checkbox" id="setting-{{ $key }}" name="{{ $key }}" value="1" @checked(old($key, $values[$key])) class="w-5 h-5 rounded border-gray-300 text-brand focus:ring-brand">
                                {{ $field['label'] }}
                            </label>
                        @else
                        <label for="setting-{{ $key }}" class="block text-sm font-bold text-gray-700 mb-2">{{ $field['label'] }}</label>
                        <input type="number" id="setting-{{ $key }}" name="{{ $key }}" min="{{ $field['min'] ?? 0 }}" max="{{ $field['max'] ?? '' }}" required
                               value="{{ old($key, $values[$key]) }}"
                               class="w-full sm:max-w-md rounded-xl border-gray-300 focus:border-brand focus:ring-brand">
                        @endif
                        @if ($field['help'])
                            <p class="text-xs text-gray-500 mt-1">{{ $field['help'] }}</p>
                        @endif
                        <x-input-error :messages="$errors->get($key)" class="mt-2" />
                    </div>
                @endforeach
            @endif

            <div class="pt-4 border-t border-gray-100 flex justify-end">
                <button type="submit" class="bg-brand hover:bg-brand-dark text-white font-bold py-2.5 px-6 rounded-xl transition shadow-sm">
                    Salvar configurações
                </button>
            </div>
        </form>

    </div>
</x-app-layout>
