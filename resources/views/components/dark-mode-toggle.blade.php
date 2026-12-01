@props(['action', 'form' => null])
{{--
    Modo escuro ON/OFF do usuário logado (salvo no perfil dele). A linha inteira é o botão; a tela já troca ao tocar.
    Dentro de outro formulário, passe :form="id" e coloque <x-dark-mode-toggle.form id="..." :action="..."/> fora dele
    (formulário não pode ficar dentro de formulário).
--}}
@php($on = (bool) auth()->user()?->dark_mode)
@if ($form)
    <div {{ $attributes }}>
@else
    <form method="POST" action="{{ $action }}" {{ $attributes }}>
        @csrf
        @method('PUT')
@endif
    <input type="hidden" name="dark_mode" value="{{ $on ? 0 : 1 }}" @if ($form) form="{{ $form }}" @endif>
    <button type="submit" role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" @if ($form) form="{{ $form }}" @endif
            onclick="document.documentElement.classList.toggle('dark'); this.setAttribute('aria-checked', this.getAttribute('aria-checked') === 'true' ? 'false' : 'true')"
            class="group w-full min-h-[44px] flex items-center justify-between gap-4 text-left rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand">
        <span class="text-sm font-bold text-gray-900">Modo escuro</span>
        <span aria-hidden="true" class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors motion-reduce:transition-none bg-gray-300 group-aria-checked:bg-brand">
            <span class="inline-block h-5 w-5 rounded-full bg-white shadow transition-transform motion-reduce:transition-none manter-claro translate-x-1 group-aria-checked:translate-x-6"></span>
        </span>
    </button>
@if ($form)
    </div>
@else
    </form>
@endif
