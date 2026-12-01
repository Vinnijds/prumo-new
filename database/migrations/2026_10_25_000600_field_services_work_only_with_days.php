<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Serviços externos passam a trabalhar só com dias:
 *  - services.duration_minutes pode ficar vazio (os serviços externos usam só duration_days; 0 = menos de 1 dia);
 *  - os dias de trabalho de cada empresa de serviços externos vão para a configuração `workdays`;
 *  - as visitas viram datas inteiras: início às 00:00 do primeiro dia e término às 23:59:59 do último,
 *    work_days = dias de trabalho do período, sem minutos. Visitas ativas que passam a dividir o mesmo dia
 *    do mesmo instalador ficam marcadas como "menos de 1 dia" (shares_day), para não ferir visits_no_overlap.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedInteger('duration_minutes')->nullable()->change();
        });

        foreach (DB::table('businesses')->where('type', 'field_service')->pluck('id') as $businessId) {
            $workdays = DB::table('business_hours')->where('business_id', $businessId)->pluck('day_of_week')->map(fn ($d) => (int) $d)->unique()->sort()->values()->all() ?: [1, 2, 3, 4, 5];
            DB::table('settings')->updateOrInsert(['business_id' => $businessId, 'key' => 'workdays'], ['value' => implode(',', $workdays), 'type' => 'string', 'updated_at' => now(), 'created_at' => now()]);

            // Serviços sem dias definidos: 8h ou mais vira dias inteiros (8h = 1 dia); menos que isso, "menos de 1 dia"
            foreach (DB::table('services')->where('business_id', $businessId)->whereNull('duration_days')->get(['id', 'duration_minutes']) as $service) {
                DB::table('services')->where('id', $service->id)->update(['duration_days' => intdiv((int) $service->duration_minutes, 480) ?: null]);
            }

            $lastActiveDay = [];
            $plan = [];
            $visits = DB::table('visits')->where('business_id', $businessId)->orderBy('professional_id')->orderBy('starts_at')->get();
            foreach ($visits as $visit) {
                $start = CarbonImmutable::parse($visit->starts_at)->startOfDay();
                $endRaw = CarbonImmutable::parse($visit->ends_at);
                $end = ($endRaw->eq($endRaw->startOfDay()) && $endRaw->gt($start) ? $endRaw->subDay() : $endRaw)->endOfDay();
                $days = 0;
                for ($d = $start; $d->lte($end); $d = $d->addDay()) {
                    $days += in_array($d->dayOfWeek, $workdays, true) ? 1 : 0;
                }

                $sharesDay = (bool) $visit->shares_day;
                if (in_array($visit->status, ['scheduled', 'in_progress'], true)) {
                    $previous = $lastActiveDay[$visit->professional_id] ?? null;
                    if ($previous && $start->lte($previous)) {
                        $sharesDay = true; // agora divide um dia com outra visita do instalador
                    }
                    if (!$sharesDay) {
                        $lastActiveDay[$visit->professional_id] = $end;
                    }
                }

                $plan[] = [$visit->id, [
                    'starts_at' => $start->toDateTimeString(),
                    'ends_at' => $end->toDateTimeString(),
                    'work_days' => max(1, $days),
                    'work_minutes' => null,
                    'shares_day' => $sharesDay,
                ]];
            }

            // Primeiro as que passam a dividir o dia (saem da restrição do PostgreSQL), depois as demais
            usort($plan, fn ($a, $b) => $b[1]['shares_day'] <=> $a[1]['shares_day']);
            foreach ($plan as [$id, $values]) {
                DB::table('visits')->where('id', $id)->update($values);
            }
        }
    }

    public function down(): void
    {
        // Sem volta automática: os horários antigos das visitas não são guardados.
    }
};
