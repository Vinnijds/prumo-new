<?php

namespace App\Services;

use App\Models\Service;
use App\Models\Setting;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;

/**
 * Calendário de trabalho dos instaladores, só com dias (a agenda de visitas não usa horários):
 *  - o expediente é a lista de dias da semana em que a empresa trabalha (Configurações > Expediente);
 *  - um serviço dura N dias de trabalho, ou "menos de 1 dia" (0), que ocupa um dia e pode dividi-lo com outros;
 *  - os dias de trabalho de um serviço contam a partir do dia de início, pulando os dias de folga.
 *
 * Uma visita ocupa [início do primeiro dia, fim do último dia]: datas inteiras, sem hora marcada.
 */
class WorkCalendar
{
    /** Limite de busca ao estender um serviço longo pelos dias de trabalho. */
    private const MAX_DAYS = 400;

    /** Dias da semana de trabalho quando a empresa ainda não definiu (seg a sex). */
    private const DEFAULT_WORKDAYS = [1, 2, 3, 4, 5];

    private ?array $workdays = null;

    /**
     * Dias da semana de trabalho (0 = domingo … 6 = sábado), da configuração `workdays`
     * (gravada para as empresas antigas pela migração 2026_10_25_000600).
     */
    public function workdays(): array
    {
        if ($this->workdays !== null) {
            return $this->workdays;
        }

        $days = array_map('intval', array_filter(explode(',', (string) Setting::getVal('workdays')), 'strlen'));

        return $this->workdays = $days ? array_values(array_unique($days)) : self::DEFAULT_WORKDAYS;
    }

    public function isWorkday(CarbonInterface $date): bool
    {
        return in_array($date->dayOfWeek, $this->workdays(), true);
    }

    /** Dias de trabalho do serviço: N, ou 0 para "menos de 1 dia". */
    public function serviceDays(Service $service): int
    {
        return (int) ($service->duration_days ?? 0);
    }

    /** Último dia de trabalho de um serviço de $days dias que começa em $start (0 ou 1 = o próprio dia). */
    public function lastDay(CarbonImmutable $start, int $days): CarbonImmutable
    {
        $day = $start->startOfDay();
        $remaining = max(1, $days) - 1;

        for ($i = 0; $remaining > 0; $i++) {
            if ($i > self::MAX_DAYS) {
                throw new DomainException('Não há dias de trabalho suficientes para essa duração. Revise o expediente.');
            }
            $day = $day->addDay();
            if ($this->isWorkday($day)) {
                $remaining--;
            }
        }

        return $day;
    }

    /** O serviço [início, término] ocupa este dia? Só conta dia de trabalho dentro do período. */
    public function worksOn(CarbonInterface $start, CarbonInterface $end, CarbonInterface $date): bool
    {
        $day = CarbonImmutable::instance($date)->startOfDay();

        return $this->isWorkday($day)
            && $day->gte(CarbonImmutable::instance($start)->startOfDay())
            && $day->lte(CarbonImmutable::instance($end)->startOfDay());
    }

    /** Dias de trabalho de [início, término], contando os dois (mínimo 1). */
    public function workDaysBetween(CarbonInterface $start, CarbonInterface $end): int
    {
        $days = 0;
        $last = CarbonImmutable::instance($end)->startOfDay();
        for ($day = CarbonImmutable::instance($start)->startOfDay(); $day->lte($last); $day = $day->addDay()) {
            $days += $this->isWorkday($day) ? 1 : 0;
        }

        return max(1, $days);
    }
}
