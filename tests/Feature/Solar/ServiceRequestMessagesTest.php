<?php

namespace Tests\Feature\Solar;

use App\Models\Business;
use App\Models\ServiceRequestMessage;
use App\Models\Visit;

/**
 * Anotações internas (equipe e empresa) e atualizações para o cliente: quem lê, quem escreve e a separação entre elas.
 */
class ServiceRequestMessagesTest extends FieldServiceTestCase
{
    private const NOTE = 'Telhado com telhas quebradas, sugiro cobrar R$ 300 a mais';
    private const UPDATE = 'Material separado, a equipe chega às 9h';

    private function scheduledRequest()
    {
        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request, $this->installer)->assertSessionHasNoErrors();

        return $request;
    }

    private function postMessage($user, $request, string $visibility, string $body)
    {
        $route = $user->isAdmin() ? 'admin.service_requests.messages.store' : 'app.team_messages.store';

        return $this->actingAs($user)->post(route($route, $request), ['visibility' => $visibility, 'body' => $body]);
    }

    private function messageCount(): int
    {
        return ServiceRequestMessage::withoutGlobalScopes()->count();
    }

    public function test_installer_and_admin_add_notes_and_updates_with_author_and_date()
    {
        $request = $this->scheduledRequest();
        $visit = Visit::withoutGlobalScopes()->firstOrFail();

        $this->postMessage($this->installer, $request, 'internal', self::NOTE)->assertSessionHasNoErrors();
        $this->postMessage($this->admin, $request, 'internal', 'Pode cobrar, combinei com o cliente')->assertSessionHasNoErrors();
        $this->postMessage($this->installer, $request, 'customer', self::UPDATE)->assertSessionHasNoErrors();

        $note = ServiceRequestMessage::withoutGlobalScopes()->where('visibility', 'internal')->firstOrFail();
        $this->assertSame($this->installer->id, $note->author_id);
        $this->assertSame($this->solar->id, $note->business_id);
        $this->assertNotNull($note->created_at);

        // Histórico completo para a equipe, com autor
        $this->actingAs($this->installer)->get(route('app.visits.show', $visit))
            ->assertSee(self::NOTE)->assertSee('Pode cobrar, combinei com o cliente')->assertSee(self::UPDATE)->assertSee($this->admin->name);
        $this->actingAs($this->admin)->get(route('admin.service_requests.show', $request))
            ->assertSee(self::NOTE)->assertSee(self::UPDATE);
    }

    public function test_customer_sees_only_public_updates()
    {
        $request = $this->scheduledRequest();
        $this->postMessage($this->installer, $request, 'internal', self::NOTE);
        $this->postMessage($this->admin, $request, 'customer', self::UPDATE);
        $this->postMessage($this->installer, $request, 'customer', 'Chegando em 30 minutos');

        $this->asCustomer()->get(route('app.service_requests.show', $request))
            ->assertOk()
            ->assertSee(self::UPDATE)->assertSee('Chegando em 30 minutos')->assertSee($this->installer->name)
            ->assertDontSee(self::NOTE)->assertDontSee('R$ 300');
    }

    public function test_only_involved_team_can_write_and_customers_cannot()
    {
        $request = $this->scheduledRequest();

        // Instalador sem visita nesta solicitação
        $this->postMessage($this->otherInstaller, $request, 'internal', 'Intruso')->assertForbidden();
        // Instalador inativo perde o acesso
        $this->installer->update(['status' => 'inactive']);
        $this->postMessage($this->installer->fresh(), $request, 'internal', 'Inativo')->assertForbidden();
        // Cliente (mesmo o dono) não escreve pelas rotas da equipe
        $this->asCustomer()->post(route('app.team_messages.store', $request), ['visibility' => 'customer', 'body' => 'Cliente'])
            ->assertStatus(302);
        $this->assertSame(0, $this->messageCount());

        // Conta de outra empresa do banco é desconectada
        $otherAdmin = $this->staff('admin', Business::factory()->create(['slug' => 'outra']));
        $this->postMessage($otherAdmin, $request, 'internal', 'Outra empresa')->assertRedirect('/login');
        $this->assertSame(0, $this->messageCount());
    }

    public function test_messages_stay_available_after_the_visit_is_done_and_are_append_only()
    {
        $request = $this->scheduledRequest();
        $visit = Visit::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($this->installer)->post(route('app.visits.start', $visit));
        $this->actingAs($this->installer)->post(route('app.visits.complete', $visit));

        $this->postMessage($this->installer, $request, 'internal', 'Ficou um cabo sobrando no local')->assertSessionHasNoErrors();
        $this->postMessage($this->installer, $request, 'internal', 'Segunda anotação')->assertSessionHasNoErrors();
        $this->assertSame(2, $this->messageCount());

        $this->postMessage($this->installer, $request, 'secret', 'x')->assertSessionHasErrors('visibility');
        $this->postMessage($this->installer, $request, 'internal', '')->assertSessionHasErrors('body');
        $this->postMessage($this->installer, $request, 'internal', str_repeat('a', 2001))->assertSessionHasErrors('body');
        $this->assertSame(2, $this->messageCount());
    }
}
