<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\WorkCalendar;
use Illuminate\Http\Request;

/**
 * Expediente da empresa: só os dias da semana em que os instaladores trabalham (configuração `workdays`).
 * Não há horários: a agenda de visitas é por dias (ver WorkCalendar). Mudar os dias não cancela visitas.
 */
class WorkdaysController extends Controller
{
    /** Ordem de exibição: segunda a domingo (0 = domingo no Carbon). */
    public const DAYS = [1 => 'Segunda-feira', 2 => 'Terça-feira', 3 => 'Quarta-feira', 4 => 'Quinta-feira', 5 => 'Sexta-feira', 6 => 'Sábado', 0 => 'Domingo'];

    public function edit(WorkCalendar $calendar)
    {
        return view('admin.workdays', ['days' => self::DAYS, 'workdays' => $calendar->workdays()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'workdays' => ['required', 'array', 'min:1'],
            'workdays.*' => ['integer', 'between:0,6'],
        ], ['workdays.required' => 'Escolha pelo menos um dia de trabalho.', 'workdays.min' => 'Escolha pelo menos um dia de trabalho.']);

        Setting::put('workdays', collect($data['workdays'])->map(fn ($d) => (int) $d)->unique()->sort()->implode(','));

        return redirect()->route('admin.workdays.edit')->with('success', 'Dias de trabalho salvos. As visitas já marcadas foram mantidas.');
    }
}
