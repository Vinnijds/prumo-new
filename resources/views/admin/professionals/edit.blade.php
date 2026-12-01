<x-app-layout>
    <x-slot name="header">Editar instalador: {{ $professional->name }}</x-slot>
    <x-slot name="showBack">true</x-slot>

    <div>
        <div class="w-full">
            <div class="bg-white overflow-hidden rounded-2xl shadow-sm">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.professionals.update', $professional) }}">
                        @csrf
                        @method('PUT')

                        @if ($errors->any())
                            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-xl text-sm font-bold" role="alert">
                                Não foi possível salvar. Revise os campos destacados abaixo.
                            </div>
                        @endif

                        <!-- Nome -->
                        <div>
                            <x-input-label for="name" value="Nome" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $professional->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Email -->
                        <div class="mt-4">
                            <x-input-label for="email" :value="__('E-mail')" />
                            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email', $professional->email)" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>

                        <div class="mt-4 grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <x-input-label for="phone" value="Telefone" />
                                <x-text-input id="phone" class="block mt-1 w-full" type="tel" name="phone" data-mask="phone" :value="old('phone', $professional->phone)" placeholder="(11) 99999-9999" />
                                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="job_title" value="Cargo" />
                                <x-text-input id="job_title" class="block mt-1 w-full" type="text" name="job_title" :value="old('job_title', $professional->job_title)" placeholder="Ex: Instalador" />
                                <x-input-error :messages="$errors->get('job_title')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="status" value="Status" />
                                <select id="status" name="status" class="block mt-1 w-full border-gray-300 rounded-xl shadow-sm focus:border-brand focus:ring-brand">
                                    <option value="active" @selected(old('status', $professional->status ?? 'active') === 'active')>Ativo</option>
                                    <option value="inactive" @selected(old('status', $professional->status) === 'inactive')>Inativo</option>
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Inativo não recebe novos agendamentos ou visitas. Os já marcados continuam.</p>
                                <x-input-error :messages="$errors->get('status')" class="mt-2" />
                            </div>
                        </div>

                        <hr class="my-6 border-gray-200">
                        <h3 class="text-lg font-bold text-gray-900">Endereço</h3>
                        <p class="text-sm text-gray-500 mt-1 mb-4">Opcional. Com o ponto no mapa, vira a partida padrão do cálculo de deslocamento.</p>
                        <x-address-chooser variant="admin" :required="false" saved-label="Endereço cadastrado"
                            :value="\App\Support\Address::fromUser($professional)" :lat="$professional->latitude" :lng="$professional->longitude"
                            :reverse-url="route('admin.address_from_point')" map-hint="Arraste o pino (ou clique no mapa) até o endereço do profissional." />

                        

                        <hr class="my-6 border-gray-200">

                        <p class="text-sm text-gray-500 mb-4">Deixe a senha em branco se não quiser alterá-la.</p>

                        <!-- Password -->
                        <div class="mt-4">
                            <x-input-label for="password" :value="__('Nova Senha (Opcional)')" />
                            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" autocomplete="new-password" />
                            <x-input-error :messages="$errors->get('password')" class="mt-2" />
                        </div>

                        <!-- Confirm Password -->
                        <div class="mt-4">
                            <x-input-label for="password_confirmation" :value="__('Confirmar Nova Senha')" />
                            <x-text-input id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" />
                            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-6">
                            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand" href="{{ route('admin.professionals.index') }}">
                                Cancelar
                            </a>

                            <x-primary-button class="ms-4">
                                Salvar alterações
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
