<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use Carbon\CarbonImmutable;

/**
 * Agenda só com dias: a visita ocupa do dia de início ao último dia de trabalho do serviço (WorkCalendar).
 *
 * Coexistência: um serviço de menos de um dia pode dividir a data com outros serviços do mesmo instalador;
 * o dia continua disponível, mas vem marcado com aviso de possível conflito. Dois serviços de um dia ou mais
 * nunca se sobrepõem (bloqueia).
 */
class VisitAvailability
{
    /** Quantos dias o calendário do admin mostra. */
    public const DAYS = 60;

    /** Quantos dias o cliente pode consultar ao solicitar uma visita (padrão; a empresa ajusta em Configurações). */
    public const CUSTOMER_DAYS = 30;

    public function __construct(private WorkCalendar $calendar)
    {
    }

    /** Até quantos dias à frente o cliente pode sugerir (Configurações > customer_booking_days, 1 a 180). */
    public function customerDays(): int
    {
        return max(1, min(180, (int) Setting::getVal('customer_booking_days', self::CUSTOMER_DAYS)));
    }

    /** A empresa permite que o cliente indique um período em vez de um dia? */
    public function allowsCustomerRange(): bool
    {
        return (bool) (int) Setting::getVal('customer_date_range', 1);
    }

    /**
     * Agenda de um instalador: para cada dia, se um serviço de $serviceDays dias (0 = menos de 1 dia) pode começar
     * nele, até que dia ocuparia a agenda e se divide a data com outro serviço (aviso).
     *
     * @return array{configured: bool, days: array<int, array>}
     */
    public function forProfessional(int $professionalId, int $serviceDays, ?int $ignoreVisitId = null, int $days = self::DAYS): array
    {
        $from = CarbonImmutable::today();
        $short = $serviceDays === 0;

        // Visitas ativas do instalador que podem cruzar o período (inclusive as que começaram antes)
        $busy = Visit::with('serviceRequest.service')
            ->where('professional_id', $professionalId)
            ->active()
            ->where('ends_at', '>=', $from)
            ->when($ignoreVisitId, fn ($q) => $q->whereKeyNot($ignoreVisitId))
            ->orderBy('starts_at')
            ->get(['id', 'service_request_id', 'starts_at', 'ends_at', 'shares_day']);

        $result = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->addDays($i);
            $open = $this->calendar->isWorkday($date);
            $entry = [
                'date' => $date->toDateString(),
                'weekday' => $date->isToday() ? 'Hoje' : mb_convert_case(mb_substr($date->translatedFormat('D'), 0, 3), MB_CASE_TITLE),
                'day' => $date->format('d'),
                'month' => rtrim(mb_substr($date->translatedFormat('M'), 0, 3), '.'),
                'open' => $open,
                'available' => false,
                'warning' => false,
                'ends_at' => null,
                'ends_label' => null,
                'days' => 0,
                'occupied' => [],
            ];

            if ($open) {
                $last = $this->calendar->lastDay($date, $serviceDays);
                [$start, $end] = [$date->startOfDay(), $last->endOfDay()];
                $overlapping = $busy->filter(fn ($visit) => $visit->starts_at->lte($end) && $visit->ends_at->gte($start));
                $blocking = $short ? collect() : $overlapping->where('shares_day', false);

                $entry['available'] = $blocking->isEmpty();
                $entry['warning'] = $entry['available'] && $overlapping->isNotEmpty();
                $entry['ends_at'] = $last->toDateString();
                $entry['ends_label'] = $last->isSameDay($date) ? 'termina no mesmo dia' : 'termina ' . $last->translatedFormat('D, d/m');
                $entry['days'] = $this->calendar->workDaysBetween($start, $end);
                $entry['occupied'] = $busy->filter(fn ($visit) => $this->calendar->worksOn($visit->starts_at, $visit->ends_at, $date))
                    ->map(fn ($visit) => $visit->serviceRequest?->service?->name ?? 'Visita')->values()->all();
            }

            $result[] = $entry;
        }

        return ['configured' => true, 'days' => $result];
    }

    /**
     * Dias que o cliente pode sugerir: dias em que ao menos um instalador ativo pode começar o serviço
     * (mesma regra da agenda do instalador). Só datas; nunca revela visitas, serviços ou clientes.
     * Não reserva nada: a empresa confirma.
     *
     * @return array{configured: bool, days: array<int, array{date: string, weekday: string, day: string, month: string}>, allow_range: bool}
     */
    public function forCustomer(int $serviceDays, ?int $days = null): array
    {
        $days ??= $this->customerDays();

        $available = [];
        foreach (User::professionals()->where('status', 'active')->pluck('id') as $professionalId) {
            foreach ($this->forProfessional($professionalId, $serviceDays, null, $days)['days'] as $day) {
                if ($day['available']) {
                    $available[$day['date']] = array_intersect_key($day, array_flip(['date', 'weekday', 'day', 'month']));
                }
            }
        }
        ksort($available);

        return ['configured' => true, 'days' => array_values($available), 'allow_range' => $this->allowsCustomerRange()];
    }

    /** O período sugerido está dentro dos dias oferecidos e tem ao menos um dia disponível? */
    public function offersPeriodToCustomer(string $from, string $until, int $serviceDays): bool
    {
        $today = CarbonImmutable::today();
        if ($from < $today->toDateString() || $until > $today->addDays($this->customerDays() - 1)->toDateString()) {
            return false;
        }

        return collect($this->forCustomer($serviceDays)['days'])->contains(fn ($day) => $day['date'] >= $from && $day['date'] <= $until);
    }
}
