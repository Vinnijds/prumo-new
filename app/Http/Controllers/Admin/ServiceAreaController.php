<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceArea;
use App\Support\Address;
use App\Support\Company;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Área de atendimento: municípios ou estados inteiros. Sem nenhuma área cadastrada, a empresa atende qualquer lugar.
 * A lista é filtrada por estado (UF).
 */
class ServiceAreaController extends Controller
{
    public function index(Request $request)
    {
        $all = ServiceArea::orderBy('state')->orderBy('city_key')->get();
        $states = $all->pluck('state')->unique()->values();

        $uf = strtoupper((string) $request->query('uf'));
        $uf = $states->contains($uf) ? $uf : null;

        // Estado escolhido (filtro) ou todos, agrupados por UF; estado inteiro aparece primeiro no grupo
        $groups = $all->when($uf, fn ($areas) => $areas->where('state', $uf))->groupBy('state');

        return view('admin.areas.index', [
            'groups' => $groups,
            'states' => $states,
            'counts' => $all->countBy('state'),
            'uf' => $uf,
            'total' => $all->count(),
        ]);
    }

    public function store(Request $request)
    {
        $wholeState = $request->input('scope') === 'state';
        $state = strtoupper((string) $request->input('state'));
        $city = $wholeState ? null : trim((string) $request->input('city'));

        $request->merge(['state' => $state, 'city' => $city, 'city_key' => $city ? Address::cityKey($city) : '']);

        $data = $request->validate([
            'scope' => ['required', Rule::in(['city', 'state'])],
            'state' => ['required', Rule::in(Address::STATES)],
            'city' => [Rule::requiredIf(!$wholeState), 'nullable', 'string', 'max:100'],
            'city_key' => [Rule::unique('service_areas', 'city_key')->where('business_id', Company::id())->where('state', $state)],
        ], [
            'city_key.unique' => $wholeState ? 'Este estado inteiro já está na área de atendimento.' : 'Este município já está na área de atendimento.',
        ], ['city' => 'município', 'state' => 'UF']);

        if (!$wholeState && ServiceArea::where('state', $state)->where('city_key', '')->exists()) {
            return back()->withInput()->withErrors(['city' => "O estado {$state} já é atendido por inteiro."]);
        }

        $area = ServiceArea::create(['city' => $data['city'], 'state' => $data['state']]);

        // Com o estado inteiro atendido, os municípios avulsos dele ficam redundantes
        if ($wholeState) {
            ServiceArea::where('state', $state)->where('city_key', '<>', '')->delete();
        }

        $message = $wholeState
            ? "Todo o estado {$state} agora está na área de atendimento."
            : "{$area->label} adicionado à área de atendimento.";

        return redirect()->route('admin.service_areas.index', ['uf' => $state])->with('success', $message);
    }

    public function destroy(ServiceArea $serviceArea)
    {
        $serviceArea->delete();

        return back()->with('success', "{$serviceArea->label} removido da área de atendimento.");
    }
}
