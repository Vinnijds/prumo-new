{{-- Símbolo do serviço no calendário . $service = null ao criar. --}}
@php($current = old('icon', $service?->icon))
<fieldset class="mt-6">
    <legend class="block font-medium text-sm text-gray-700">Ícone no calendário <span class="font-normal text-gray-500">(opcional)</span></legend>
    <p class="text-xs text-gray-500 mt-1">Aparece na Visão geral para identificar o serviço. Sem escolha, o sistema usa um ícone pela ordem de cadastro.</p>
    <div class="mt-3 grid grid-cols-4 sm:grid-cols-5 lg:grid-cols-10 gap-2">
        <label class="cursor-pointer">
            <input type="radio" name="icon" value="" class="peer sr-only" @checked(!$current)>
            <span class="flex flex-col items-center justify-center gap-1 h-20 rounded-xl border-2 border-gray-200 text-gray-500 text-xs font-bold peer-checked:border-brand peer-checked:text-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand">Automático</span>
        </label>
        @foreach (\App\Support\CalendarStyle::ICON_SET as $key => [$label, $path])
            <label class="cursor-pointer" title="{{ $label }}">
                <input type="radio" name="icon" value="{{ $key }}" class="peer sr-only" @checked($current === $key)>
                <span class="flex flex-col items-center justify-center gap-1 h-20 rounded-xl border-2 border-gray-200 text-gray-600 peer-checked:border-brand peer-checked:text-brand peer-focus-visible:ring-2 peer-focus-visible:ring-brand">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}"></path></svg>
                    <span class="text-[11px] font-bold leading-tight text-center">{{ $label }}</span>
                </span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('icon')" class="mt-2" />
</fieldset>
