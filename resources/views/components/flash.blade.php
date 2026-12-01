{{-- Aviso de sucesso/erro padrão do painel: aparece no canto superior direito e some sozinho --}}
@php
    // "status" é o retorno padrão das telas de perfil do Laravel
    $statusMessages = ['profile-updated' => 'Perfil atualizado com sucesso.', 'password-updated' => 'Senha atualizada com sucesso.'];
    $message = session('success') ?? session('error') ?? ($statusMessages[session('status')] ?? null);
    $isError = ! session('success') && session('error');
@endphp

@if ($message)
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 5000)" x-show="show"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         role="{{ $isError ? 'alert' : 'status' }}"
         class="fixed top-4 right-4 left-4 sm:left-auto z-50 sm:w-96 flex items-start gap-3 bg-white rounded-2xl shadow-lg border border-gray-100 p-4">
        <span class="shrink-0 w-8 h-8 rounded-full flex items-center justify-center {{ $isError ? 'bg-red-50 text-red-600' : 'bg-green-50 text-green-600' }}">
            @if ($isError)
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 9v4m0 4h.01"/></svg>
            @else
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            @endif
        </span>
        <p class="flex-1 text-sm font-bold text-gray-800 pt-1.5">{{ $message }}</p>
        <button type="button" @click="show = false" class="shrink-0 text-gray-400 hover:text-gray-700 pt-1" aria-label="Fechar aviso">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
@endif
