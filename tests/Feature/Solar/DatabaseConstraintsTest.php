<?php

namespace Tests\Feature\Solar;

use App\Models\Visit;
use App\Support\Company;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Garantias no próprio banco (PostgreSQL): mesmo gravando direto, sem passar pela aplicação,
 * o mesmo instalador não fica com duas visitas ativas sobrepostas.
 */
class DatabaseConstraintsTest extends FieldServiceTestCase
{
    public function test_postgres_refuses_overlapping_active_visits_for_the_same_installer()
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Restrição de exclusão existe só no PostgreSQL (no SQLite a aplicação usa trava + checagem).');
        }

        [$first] = $this->submitRequest();
        [$second] = $this->submitRequest();

        $create = fn ($request, $start, $end, $installer, $status = 'scheduled') => value(fn () => Visit::create([
            'service_request_id' => $request->id, 'professional_id' => $installer->id, 'kind' => 'service',
            'starts_at' => $start, 'ends_at' => $end, 'status' => $status,
        ]));

        $create($first, '2026-11-03 09:00', '2026-11-03 11:00', $this->installer);

        // Outro instalador, horário encostado ou visita cancelada: permitido
        $create($second, '2026-11-03 09:00', '2026-11-03 11:00', $this->otherInstaller);
        $create($second, '2026-11-03 11:00', '2026-11-03 12:00', $this->installer);
        $create($second, '2026-11-03 10:00', '2026-11-03 10:30', $this->installer, 'cancelled');

        try {
            DB::transaction(fn () => $create($second, '2026-11-03 10:00', '2026-11-03 10:30', $this->installer));
            $this->fail('O banco aceitou duas visitas ativas sobrepostas.');
        } catch (QueryException $e) {
            $this->assertSame('23P01', $e->errorInfo[0]); // exclusion_violation
        }
    }
}
