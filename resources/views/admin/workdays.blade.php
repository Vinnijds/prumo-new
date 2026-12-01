<x-app-layout>
    <x-settings-nav current="hours" />

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 md:p-8 max-w-2xl">
        <h2 class="text-lg font-black text-gray-900">Dias de trabalho</h2>
        <p class="text-sm text-gray-500 mt-1">Os serviços são marcados por dia, sem horário. Um serviço de 3 dias ocupa 3 dias de trabalho seguidos; os dias de folga não contam.</p>

        <form method="POST" action="{{ route('admin.workdays.update') }}" class="mt-6 space-y-6">
            @csrf
            @method('PUT')
            <fieldset>
                <legend class="sr-only">Dias da semana em que a empresa trabalha</legend>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                    @foreach ($days as $dow => $label)
                        <label class="flex items-center gap-3 min-h-[48px] px-4 rounded-xl border-2 border-transparent bg-gray-50 cursor-pointer has-[:checked]:border-brand has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-brand">
                            <input type="checkbox" name="workdays[]" value="{{ $dow }}" @checked(in_array($dow, old('workdays', $workdays))) class="w-5 h-5 rounded border-gray-300 text-brand focus:ring-brand">
                            <span class="font-bold text-gray-900">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('workdays')" class="mt-2" />
            </fieldset>

            <p class="text-xs text-gray-500">Mudar os dias não move nem cancela visitas já marcadas; vale para as próximas que forem marcadas.</p>

            <div class="flex justify-end">
                <button class="bg-brand hover:bg-brand-dark text-white font-bold py-2.5 px-6 rounded-xl transition shadow-sm">Salvar dias de trabalho</button>
            </div>
        </form>
    </div>
</x-app-layout>
