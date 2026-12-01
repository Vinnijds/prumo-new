<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Support\CalendarStyle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Catálogo de serviços oferecidos (ex: instalação, manutenção, vistoria). A duração é em dias de trabalho
 * (0 = "menos de 1 dia", que pode dividir a data com outros serviços); ver WorkCalendar.
 */
class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::latest()->paginate(10);

        return view('admin.services.index', compact('services'));
    }

    public function create()
    {
        return view('admin.services.create');
    }

    public function store(Request $request)
    {
        Service::create($this->validated($request));

        return redirect()->route('admin.services.index')->with('success', 'Serviço criado com sucesso.');
    }

    public function edit(Service $service)
    {
        return view('admin.services.edit', ['service' => $service]);
    }

    public function update(Request $request, Service $service)
    {
        $service->update($this->validated($request));

        return redirect()->route('admin.services.index')->with('success', 'Serviço atualizado com sucesso.');
    }

    public function destroy(Service $service)
    {
        $service->delete();

        return redirect()->route('admin.services.index')->with('success', 'Serviço removido com sucesso.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'icon' => ['nullable', Rule::in(array_keys(CalendarStyle::ICON_SET))],
            'duration_days' => ['required', 'integer', 'min:0', 'max:' . VisitController::MAX_DAYS],
        ], [], ['duration_days' => 'duração', 'icon' => 'ícone']);

        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'icon' => $data['icon'] ?? null,
            'duration_days' => (int) $data['duration_days'] ?: null,
        ];
    }
}
