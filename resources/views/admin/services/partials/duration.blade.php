{{--
    Duração do serviço: só dias (ou "menos de 1 dia", que pode dividir a data com outros serviços do instalador).
    Parâmetros: $service (ou null)
--}}
@php
    $currentDays = $service ? (int) $service->duration_days : 1;
    $currentDays = (int) old('duration_days', $currentDays);
@endphp


    <div>
        <x-input-label for="duration_days" value="Duração" />
        <select id="duration_days" name="duration_days" required class="block w-full mt-1 rounded-xl border-gray-300 shadow-sm focus:border-brand focus:ring-brand">
            <option value="0" @selected($currentDays === 0)>Menos de 1 dia (pode dividir a data com outro serviço)</option>
            @foreach (range(1, 60) as $days)
                <option value="{{ $days }}" @selected($currentDays === $days)>{{ $days }} {{ $days === 1 ? 'dia' : 'dias' }}</option>
            @endforeach
        </select>
        <p class="text-xs text-gray-500 mt-1">Contados em dias de trabalho (folgas não contam).</p>
        <x-input-error :messages="$errors->get('duration_days')" class="mt-2" />
    </div>

