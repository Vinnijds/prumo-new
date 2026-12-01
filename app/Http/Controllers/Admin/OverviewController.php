<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\User;
use App\Enums\VisitStatus;
use App\Models\Visit;
use App\Services\WorkCalendar;
use App\Support\CalendarStyle;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Visão geral da empresa: calendário do mês com todos os serviços feitos, em andamento e agendados.
 * Cada profissional tem uma cor e cada serviço um símbolo. Um serviço longo aparece em cada dia de
 * trabalho que ocupa; dias sem expediente (folga) e trechos fora do expediente não contam.
 */
class OverviewController extends Controller
{
    /** Situações mostradas: o que foi feito, está sendo feito ou vai ser feito. */
    private const SHOWN = [VisitStatus::Scheduled, VisitStatus::InProgress, VisitStatus::Completed];

    public function index(Request $request, WorkCalendar $calendar)
    {
        $month = $this->month($request->query('mes'));
        $gridStart = $month->startOfWeek(CarbonImmutable::MONDAY);
        $gridEnd = $month->endOfMonth()->endOfWeek(CarbonImmutable::SUNDAY)->startOfDay();

        $visits = Visit::with(['serviceRequest.customer', 'serviceRequest.service', 'serviceRequest.location', 'professional'])
            ->whereIn('status', array_map(fn ($status) => $status->value, self::SHOWN))
            ->where('starts_at', '<', $gridEnd->addDay())
            ->where('ends_at', '>', $gridStart)
            ->orderBy('starts_at')
            ->get();

        $professionals = User::withTrashed()->professionals()->orderBy('id')->get();
        $services = Service::withTrashed()->orderBy('id')->get();
        $colors = CalendarStyle::colors($professionals);
        $icons = CalendarStyle::icons($services);

        // Dias de trabalho de cada visita, para mostrar "dia 2 de 3" em serviços longos
        $workDays = $visits->mapWithKeys(fn (Visit $visit) => [$visit->id => $this->workDays($calendar, $visit)]);

        $weeks = [];
        for ($day = $gridStart; $day->lte($gridEnd); $day = $day->addDay()) {
            $dayVisits = $visits->filter(fn (Visit $visit) => $calendar->worksOn($visit->starts_at, $visit->ends_at, $day))
                ->map(fn (Visit $visit) => [
                    'visit' => $visit,
                    'day' => array_search($day->toDateString(), $workDays[$visit->id], true) + 1,
                    'of' => count($workDays[$visit->id]),
                ])->values();

            $weeks[intdiv($gridStart->diffInDays($day), 7)][] = [
                'date' => $day,
                'inMonth' => $day->month === $month->month,
                'open' => $calendar->isWorkday($day),
                'visits' => $dayVisits,
            ];
        }

        $inMonth = $visits->filter(fn (Visit $visit) => $visit->starts_at->lte($month->endOfMonth()) && $visit->ends_at->gte($month));
        $counts = [
            'scheduled' => $inMonth->where('status', VisitStatus::Scheduled)->count(),
            'in_progress' => $inMonth->where('status', VisitStatus::InProgress)->count(),
            'completed' => $inMonth->where('status', VisitStatus::Completed)->count(),
        ];

        // Legenda: só quem aparece no mês, mais os profissionais ativos
        $shownProfessionals = $professionals->filter(fn ($p) => $visits->contains('professional_id', $p->id) || ($p->status === 'active' && !$p->trashed()));
        $shownServices = $services->filter(fn ($s) => $visits->contains(fn ($v) => $v->serviceRequest->service_id === $s->id) || ($s->active && !$s->trashed()));

        return view('admin.overview', compact('month', 'weeks', 'colors', 'icons', 'counts', 'shownProfessionals', 'shownServices'));
    }

    /** Datas (Y-m-d) dos dias de trabalho da visita, em ordem. */
    private function workDays(WorkCalendar $calendar, Visit $visit): array
    {
        $days = [];
        for ($day = CarbonImmutable::instance($visit->starts_at)->startOfDay(); $day->lt($visit->ends_at); $day = $day->addDay()) {
            if ($calendar->worksOn($visit->starts_at, $visit->ends_at, $day)) {
                $days[] = $day->toDateString();
            }
        }

        return $days ?: [CarbonImmutable::instance($visit->starts_at)->toDateString()];
    }

    private function month(?string $value): CarbonImmutable
    {
        return $value && preg_match('/^\d{4}-\d{2}$/', $value)
            ? CarbonImmutable::createFromFormat('Y-m-d', "{$value}-01")->startOfDay()
            : CarbonImmutable::today()->startOfMonth();
    }
}
