{{--
    Código de indicação do usuário logado (admin ou profissional): mostrar, gerar outro (o anterior deixa de valer)
    e desativar. Parâmetros: $generateRoute, $revokeRoute.
--}}
@php
    $referralCode = auth()->user()->referral_code;
    // Online o endereço da empresa já identifica a empresa; localmente o app fica em outra porta
    $appBase = rtrim(config('app.client_url'), '/');
    $referralLink = $referralCode ? $appBase . '/app/cadastro/profissional?indicacao=' . $referralCode : null;
@endphp
<section class="bg-white rounded-3xl shadow-sm border border-gray-100 p-6 mb-6" aria-labelledby="referral-title">
    <h2 id="referral-title" class="text-lg font-black text-gray-900">Indicar profissional</h2>
    <p class="text-sm text-gray-500 mt-1">Quem se cadastrar com o seu código aparece em destaque, com "Indicado por" o seu nome. A empresa ainda aprova ou recusa cada cadastro.</p>

    @if ($referralCode)
        <p class="mt-4 font-display font-extrabold text-3xl tracking-widest text-gray-900 select-all">{{ $referralCode }}</p>
        <div class="mt-2.5 flex flex-wrap items-center gap-2" x-data="{ copied: false }">
            <p class="text-xs text-gray-500 break-all flex-1 min-w-0">Link: <span class="select-all">{{ $referralLink }}</span></p>
            <button type="button" @click="navigator.clipboard?.writeText(@js($referralLink)).then(() => { copied = true; setTimeout(() => copied = false, 2500) })"
                    :class="copied ? 'bg-green-50 text-green-700' : 'bg-brand/15 text-brand hover:bg-brand hover:text-white'"
                    class="min-h-[42px] px-4 rounded-full font-bold text-sm transition" x-text="copied ? 'Link copiado ✓' : 'Copiar link'">Copiar link</button>
            <span class="sr-only" role="status" x-text="copied ? 'Link copiado' : ''"></span>
        </div>
    @else
        <p class="mt-4 text-sm font-bold text-gray-600">Você não tem código ativo.</p>
    @endif
    <x-input-error :messages="$errors->get('referral')" class="mt-2" />

    <div class="mt-4 flex flex-wrap gap-2">
        <form method="POST" action="{{ $generateRoute }}">
            @csrf
            <button class="px-5 py-2.5 rounded-full bg-gray-900 hover:bg-gray-800 text-white font-bold text-sm shadow-sm transition">{{ $referralCode ? 'Gerar novo código' : 'Gerar código' }}</button>
        </form>
        @if ($referralCode)
            <form method="POST" action="{{ $revokeRoute }}">
                @csrf
                @method('DELETE')
                <button class="px-5 py-2.5 rounded-full bg-red-50 hover:bg-red-100 text-red-600 font-bold text-sm transition">Desativar código</button>
            </form>
        @endif
    </div>
</section>
