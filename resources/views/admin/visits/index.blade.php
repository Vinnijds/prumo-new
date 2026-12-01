<x-app-layout>
    <x-slot name="header">Agenda de visitas</x-slot>

    @php($input = 'rounded-xl border-gray-300 focus:border-brand focus:ring-brand text-sm')

    <form method="GET" class="bg-white rounded-3xl shadow-sm border border-gray-100 p-5 mb-6 flex flex-wrap items-end gap-3">
        <label class="text-sm"><span class="block font-bold text-gray-700 mb-1">De</span>
            <input type="date" name="de" value="{{ $from->toDateString() }}" class="{{ $input }}"></label>
        <label class="text-sm"><span class="block font-bold text-gray-700 mb-1">Até</span>
            <input type="date" name="ate" value="{{ $to->toDateString() }}" class="{{ $input }}"></label>
        <label class="text-sm"><span class="block font-bold text-gray-700 mb-1">Instalador</span>
            <select name="instalador" class="{{ $input }}">
                <option value="">Todos</option>
                @foreach ($professionals as $professional)
                    <option value="{{ $professional->id }}" @selected($professionalId === $professional->id)>{{ $professional->name }}</option>
                @endforeach
            </select></label>
        <label class="text-sm flex items-center gap-2 pb-2 cursor-pointer">
            <input type="checkbox" name="todas" value="1" @checked(request()->boolean('todas')) class="rounded border-gray-300 text-brand focus:ring-brand">
            Mostrar canceladas
        </label>
        <button class="px-5 py-2.5 rounded-full bg-brand hover:bg-brand-dark text-white font-bold text-sm shadow-sm">Filtrar</button>
    </form>

    @forelse ($visits as $day => $dayVisits)
        <section class="mb-6">
            <h2 class="text-sm font-black text-gray-500 capitalize mb-2.5">{{ \Carbon\Carbon::parse($day)->translatedFormat('l, d \d\e F') }}</h2>
            <div class="bg-white rounded-3xl shadow-sm border border-gray-100 divide-y divide-gray-100 overflow-hidden">
                @foreach ($dayVisits as $visit)
                    @php($request = $visit->serviceRequest)
                    <a href="{{ route('admin.service_requests.show', $request) }}" class="group flex flex-wrap sm:flex-nowrap items-start gap-4 p-5 hover:bg-gray-50/90 transition-colors">
                        <span class="font-black text-gray-900 w-28 shrink-0">{{ $visit->period_label }}@if ($visit->shares_day)<span class="block text-xs font-bold text-gray-500">menos de 1 dia</span>@endif</span>
                        <span class="min-w-0 flex-1">
                            <span class="block font-bold text-gray-900 group-hover:text-brand transition-colors">{{ $request->service->name }} · {{ $visit->kind->label() }}</span>
                            <span class="block text-sm text-gray-600">{{ $request->location->street_line }} · {{ $request->location->district }}, {{ $request->location->city }}/{{ $request->location->state }}</span>
                            <span class="block text-sm text-gray-500 mt-0.5">{{ $request->customer->name }} · <span class="inline-block w-2.5 h-2.5 rounded-full align-middle" style="background-color: {{ $colors[$visit->professional_id] ?? '#64748B' }}" aria-hidden="true"></span> {{ $visit->professional->name }}</span>
                        </span>
                        <span class="text-xs font-bold px-2.5 py-1 rounded-full shrink-0 {{ $visit->status->badgeClasses() }}">{{ $visit->status->label() }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @empty
        <x-empty-state title="Nenhuma visita no período." description="Visitas aparecem aqui depois de agendadas a partir das solicitações aceitas." />
    @endforelse
</x-app-layout>
