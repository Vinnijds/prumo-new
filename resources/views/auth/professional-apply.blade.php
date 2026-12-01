<x-client-layout>
    @php
        $field = 'w-full px-4 py-3.5 bg-gray-100/80 border-0 rounded-2xl font-bold text-gray-900 placeholder:text-gray-400 placeholder:font-medium focus:ring-2 focus:ring-black transition';
        $label = 'block text-sm font-bold text-gray-700 mb-2';
    @endphp

    <div class="flex flex-col min-h-screen bg-white px-6 pt-8 pb-16">
        <a href="{{ route('app.professional.login.page') }}" class="w-10 h-10 bg-gray-100 rounded-full flex items-center justify-center hover:bg-gray-200 transition mb-6" aria-label="Voltar para a Área do Profissional">
            <svg class="w-5 h-5 text-gray-900" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"></path></svg>
        </a>

        <h1 class="text-3xl font-black text-gray-900 leading-tight">Pedir cadastro</h1>
        <p class="text-gray-500 mt-2 text-sm">Para trabalhar com <span class="font-bold text-gray-900">{{ $business->name }}</span>. A empresa confere os seus dados e libera o acesso. Até lá, o login fica bloqueado.</p>

        <form method="POST" action="{{ route('app.professional.apply.store') }}" class="space-y-5 mt-8">
            @csrf
            <div>
                <label for="name" class="{{ $label }}">Nome completo</label>
                <input id="name" type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" class="{{ $field }}">
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>
            <div>
                <label for="email" class="{{ $label }}">E-mail</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email" class="{{ $field }}">
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>
            <div>
                <label for="phone" class="{{ $label }}">Telefone</label>
                <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" required data-mask="phone" autocomplete="tel" class="{{ $field }}">
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>
            <div>
                <label for="password" class="{{ $label }}">Senha</label>
                <input id="password" type="password" name="password" required autocomplete="new-password" class="{{ $field }}">
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>
            <div>
                <label for="password_confirmation" class="{{ $label }}">Confirme a senha</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="{{ $field }}">
            </div>
            <div>
                <label for="message" class="{{ $label }}">Como você trabalha com a empresa? <span class="font-normal text-gray-500">(opcional)</span></label>
                <textarea id="message" name="message" rows="3" maxlength="1000" placeholder="Ex: sou instalador da equipe do Carlos desde março." class="{{ $field }}">{{ old('message') }}</textarea>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
            </div>

            <div>
                <label for="referral_code" class="{{ $label }}">Código de indicação <span class="font-normal text-gray-500">(opcional)</span></label>
                <input id="referral_code" type="text" name="referral_code" value="{{ old('referral_code', $code) }}" maxlength="20" autocomplete="off" class="{{ $field }} uppercase" placeholder="Ex: K7M2QX9A">
                <p class="text-xs text-gray-500 mt-1">Se alguém da equipe indicou você. A indicação não aprova o cadastro: a empresa analisa todos.</p>
                <x-input-error :messages="$errors->get('referral_code')" class="mt-2" />
            </div>

            <button type="submit" class="w-full bg-black text-white font-black py-4 rounded-2xl text-lg active:scale-[0.98] transition-transform">Enviar pedido</button>
        </form>
    </div>
    <x-mask-scripts />
</x-client-layout>
