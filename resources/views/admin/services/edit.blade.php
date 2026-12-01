<x-app-layout>
    <x-slot name="header">Editar serviço: {{ $service->name }}</x-slot>
    <x-slot name="showBack">true</x-slot>

    <div>
        <div class="w-full">
            <div class="bg-white overflow-hidden rounded-2xl shadow-sm">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('admin.services.update', $service) }}">
                        @csrf
                        @method('PUT')

                        <!-- Nome -->
                        <div>
                            <x-input-label for="name" :value="__('Nome do serviço')" />
                            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $service->name)" required autofocus />
                            <x-input-error :messages="$errors->get('name')" class="mt-2" />
                        </div>

                        <!-- Descrição -->
                        <div class="mt-4">
                            <x-input-label for="description" :value="__('Descrição (opcional)')" />
                            <textarea id="description" name="description" class="block mt-1 w-full rounded-xl border-gray-300 shadow-sm focus:border-brand focus:ring-brand" rows="3">{{ old('description', $service->description) }}</textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                            <!-- Preço -->
                            <div>
                                <x-input-label for="price" :value="__('Preço (R$)')" />
                                <x-text-input id="price" class="block mt-1 w-full" type="number" step="0.01" min="0" name="price" :value="old('price', $service->price)" required />
                                <x-input-error :messages="$errors->get('price')" class="mt-2" />
                            </div>

                            <!-- Duração -->
                            <div>
                                @include('admin.services.partials.duration', ['service' => $service])
                            </div>
                        </div>

                        
                            @include('admin.services.partials.icon', ['service' => $service])
                        

                        <div class="flex items-center justify-end mt-6">
                            <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand" href="{{ route('admin.services.index') }}">
                                Cancelar
                            </a>

                            <x-primary-button class="ms-4">
                                {{ __('Atualizar Serviço') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
