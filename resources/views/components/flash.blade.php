{{-- Aviso unificado (sucesso, erro, alerta ou informação) usado no painel e nos portais --}}
@php
    $statusMessages = ['profile-updated' => 'Perfil atualizado com sucesso.', 'password-updated' => 'Senha atualizada com sucesso.'];
    $kind = session('success') ? 'success'
        : (session('error') ? 'error'
        : (session('warning') ? 'warning'
        : (session('info') ? 'info'
        : (isset($statusMessages[session('status')]) ? 'success' : null))));

    $message = $kind === 'success'
        ? (session('success') ?? ($statusMessages[session('status')] ?? null))
        : ($kind ? session($kind) : null);

    $styles = [
        'success' => ['badge' => 'bg-green-50 text-green-600', 'ring' => 'border-green-200/80', 'icon' => 'M5 13l4 4L19 7'],
        'error' => ['badge' => 'bg-red-50 text-red-600', 'ring' => 'border-red-200/80', 'icon' => 'M12 9v4m0 4h.01'],
        'warning' => ['badge' => 'bg-amber-50 text-amber-700', 'ring' => 'border-amber-200/80', 'icon' => 'M12 9v4m0 4h.01'],
        'info' => ['badge' => 'bg-brand/15 text-brand', 'ring' => 'border-brand/30', 'icon' => 'M13 16h-1v-4h-1m1-4h.01'],
    ];
    $style = $styles[$kind] ?? $styles['success'];
@endphp

@if ($message)
    <div x-data="{ show: true, paused: false, timer: null, start() { this.timer = setTimeout(() => { if (!this.paused) this.show = false; }, 5200); } }"
         x-init="start()"
         @mouseenter="paused = true; clearTimeout(timer)"
         @mouseleave="paused = false; start()"
         x-show="show"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-3 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 -translate-y-2 scale-95"
         role="{{ $kind === 'error' ? 'alert' : 'status' }}"
         class="fixed top-4 right-4 left-4 sm:left-auto z-[70] sm:w-[24rem] flex items-start gap-3 bg-white/95 backdrop-blur-md rounded-2xl shadow-xl border {{ $style['ring'] }} p-4">
        <span class="shrink-0 w-9 h-9 rounded-full flex items-center justify-center {{ $style['badge'] }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="{{ $style['icon'] }}"/>
            </svg>
        </span>
        <p class="flex-1 text-sm font-bold text-gray-800 pt-1.5 leading-snug">{{ $message }}</p>
        <button type="button" @click="show = false" class="shrink-0 w-7 h-7 rounded-full flex items-center justify-center text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition" aria-label="Fechar aviso">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
@endif
