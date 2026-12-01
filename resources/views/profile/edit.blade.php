<x-app-layout>
    <x-slot name="header">Meu perfil</x-slot>
    <x-slot name="showBack">true</x-slot>

    <div class="max-w-4xl pb-10">
        <!-- Card 1: Perfil Resumo -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 flex items-center gap-6 mb-6">
            <div class="h-20 w-20 rounded-full bg-gray-200 overflow-hidden shrink-0 border-4 border-white shadow-sm flex items-center justify-center">
                @if(auth()->user()->avatar)
                    <img src="{{ Storage::disk('public')->url(auth()->user()->avatar) }}" class="h-full w-full object-cover"/>
                @else
                    <span class="h-full w-full bg-brand text-white text-2xl font-black flex items-center justify-center" aria-hidden="true">{{ collect(explode(" ", trim(auth()->user()->name)))->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode("") }}</span>
                @endif
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900">{{ auth()->user()->name }}</h2>
                <p class="text-sm text-gray-500">{{ auth()->user()->job_title ?: 'Administrador' }}</p>
            </div>
        </div>

        <!-- Card 2: Informações básicas -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8 mb-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6">Informações básicas</h3>
            
            <form id="send-verification" method="post" action="{{ route('verification.send') }}">
                @csrf
            </form>

            <form method="post" action="{{ route('profile.update') }}" class="space-y-6">
                @csrf
                @method('patch')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Nome -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">Nome completo</label>
                        <input type="text" name="name" value="{{ old('name', $user->name) }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <!-- Gênero -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">Gênero</label>
                        <select name="gender" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                            <option value="">Selecione</option>
                            <option value="Male" {{ old('gender', $user->gender) == 'Male' ? 'selected' : '' }}>Masculino</option>
                            <option value="Female" {{ old('gender', $user->gender) == 'Female' ? 'selected' : '' }}>Feminino</option>
                        </select>
                        <x-input-error :messages="$errors->get('gender')" class="mt-2" />
                    </div>

                    <!-- Data de nascimento -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">Data de nascimento</label>
                        <input type="date" name="birthday" value="{{ old('birthday', $user->birthday) }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                        <x-input-error :messages="$errors->get('birthday')" class="mt-2" />
                    </div>

                    <!-- E-mail -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">E-mail</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <!-- Telefone -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">Telefone</label>
                        <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <!-- Cargo -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">Cargo</label>
                        <input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                        <x-input-error :messages="$errors->get('job_title')" class="mt-2" />
                    </div>

                    <!-- Cidade -->
                    <div>
                        <label class="block text-sm font-medium text-gray-500 mb-2">Cidade</label>
                        <input type="text" name="city" value="{{ old('city', $user->city) }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white">
                        <x-input-error :messages="$errors->get('city')" class="mt-2" />
                    </div>
                </div>

                <div class="flex justify-end items-center gap-4 pt-4">
                    <button type="submit" class="bg-brand hover:bg-brand-dark text-white font-semibold py-2.5 px-6 rounded-lg transition duration-200 shadow-sm">
                        Salvar
                    </button>
                </div>
            </form>
        </div>

        <!-- Card 3: Mude sua senha -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8">
            <h3 class="text-lg font-bold text-gray-900 mb-6">Mude sua senha</h3>
            
            <form method="post" action="{{ route('password.update') }}" class="space-y-6">
                @csrf
                @method('put')

                <div>
                    <input type="password" name="current_password" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="Inserir senha atual">
                    <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                </div>

                <div>
                    <input type="password" name="password" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="Inserir nova senha">
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                </div>

                <div>
                    <input type="password" name="password_confirmation" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="Confirmar nova senha">
                    <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
                </div>

                <div class="pt-4">
                    <h4 class="text-sm font-semibold text-gray-900 mb-2">Requisitos de senha</h4>
                    <p class="text-xs text-gray-500 mb-2">Por favor, siga este guia para uma senha forte:</p>
                    <ul class="text-xs text-gray-500 list-disc list-inside space-y-1">
                        <li>Pelo menos um caractere especial</li>
                        <li>Mínimo de 8 caracteres</li>
                        <li>Pelo menos um número (recomendamos dois)</li>
                        <li>Altere-a com frequência</li>
                    </ul>
                </div>

                <div class="flex justify-end items-center gap-4 pt-4">
                    <button type="submit" class="bg-brand hover:bg-brand-dark text-white font-semibold py-2.5 px-6 rounded-lg transition duration-200 shadow-sm">
                        Atualizar senha
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
