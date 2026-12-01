@props(['disabled' => false])

{{-- Campo de texto (padrão do sistema) --}}
<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-gray-300 shadow-sm focus:border-brand focus:ring-brand disabled:bg-gray-100 disabled:text-gray-500']) }}>
