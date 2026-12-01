<x-app-layout>
    <x-slot name="header">Novo instalador</x-slot>
    <x-slot name="showBack">true</x-slot>

    <form method="POST" action="{{ route('admin.professionals.store') }}" enctype="multipart/form-data" class="max-w-4xl pb-10">
        @csrf
        
        <!-- Card 1: Sobre Mim -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8 mb-6">
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h2 class="text-xl font-bold text-gray-900 mb-2">Dados do instalador</h2>
                    <p class="text-sm text-gray-500">Nome, contato e acesso ao app do instalador.</p>
                </div>
                <!-- Avatar Upload -->
                <div class="relative">
                    <div class="h-16 w-16 rounded-full bg-gray-200 overflow-hidden border-2 border-white shadow-sm flex items-center justify-center relative">
                        <img id="avatar-preview" src="{{ asset('favicon.svg') }}" alt="Foto" class="h-full w-full object-cover"/>
                        <label for="avatar_upload" class="absolute inset-0 cursor-pointer flex items-center justify-center bg-black bg-opacity-0 hover:bg-opacity-20 transition">
                            <span class="sr-only">Trocar foto</span>
                        </label>
                    </div>
                    <div class="absolute -top-1 -right-1 bg-white rounded-full p-1 shadow-sm border border-gray-100 text-brand pointer-events-none">
                        <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"></path></svg>
                    </div>
                    <input type="file" id="avatar_upload" name="avatar" class="hidden" accept="image/*" onchange="previewImage(this)">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Nome -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-2">Nome completo</label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="Ex: Diego Souza">
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                
                <!-- Telefone -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-2">Telefone</label>
                    <input type="text" data-mask="phone" name="phone" value="{{ old('phone') }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="(11) 99999-9999">
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <!-- E-mail -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-2">E-mail</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="nome@email.com">
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <!-- Cargo -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-2">Cargo</label>
                    <input type="text" name="job_title" value="{{ old('job_title', 'Instalador') }}" class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="Ex: Instalador">
                    <x-input-error :messages="$errors->get('job_title')" class="mt-2" />
                </div>

                <!-- Senha -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-2">Senha</label>
                    <input type="password" name="password" required class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="********">
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <!-- Repetir Senha -->
                <div>
                    <label class="block text-sm font-medium text-gray-500 mb-2">Repetir senha</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-lg border border-gray-100 bg-gray-50 py-3 px-4 text-gray-900 focus:ring-2 focus:ring-brand focus:bg-white" placeholder="********">
                </div>
            </div>
        </div>

        <!-- Card 2: Endereço -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8 mb-8">
            <div class="mb-8">
                <h2 class="text-xl font-bold text-gray-900 mb-2">Endereço</h2>
                <p class="text-sm text-gray-500">Opcional. Com o ponto no mapa, vira a partida padrão do cálculo de deslocamento.</p>
            </div>

            <x-address-chooser variant="admin" :required="false" :reverse-url="route('admin.address_from_point')"
                map-hint="Arraste o pino (ou clique no mapa) até o endereço do profissional." />
        </div>

        <div class="flex justify-end">
            <button type="submit" class="bg-brand hover:bg-brand-dark text-white font-semibold py-3 px-8 rounded-lg transition duration-200 shadow-sm">
                Cadastrar instalador
            </button>
        </div>
    </form>

    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatar-preview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</x-app-layout>
