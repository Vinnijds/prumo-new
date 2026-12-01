<?php

namespace Tests\Feature\Solar;

use App\Models\Business;
use App\Models\ServiceLocation;
use Illuminate\Support\Facades\Http;

/**
 * Endereço com ponto no mapa (<x-address-chooser>) no perfil do cliente, no cadastro do profissional
 * e no endereço da empresa; o ponto salvo é reaproveitado nas solicitações e no deslocamento.
 */
class AddressPointEverywhereTest extends FieldServiceTestCase
{
    private function recife(array $overrides = []): array
    {
        return $overrides + [
            'postal_code' => '50030-170', 'street' => 'Rua do Bom Jesus', 'number' => '120', 'complement' => '',
            'district' => 'Recife', 'city' => 'Recife', 'state' => 'PE',
        ];
    }

    public function test_customer_profile_saves_the_point_and_new_requests_reuse_it()
    {
        $this->asCustomer()->get(route('app.profile.edit'))->assertOk()->assertSee('Marcar no mapa')->assertSee('Minha localização');

        $this->asCustomer()->post(route('app.profile.update'), ['name' => 'Cliente Solar'] + $this->recife(['latitude' => '-8.0631', 'longitude' => '-34.8711']))
            ->assertSessionHasNoErrors();
        $customer = $this->customer->fresh();
        $this->assertSame('Rua do Bom Jesus', $customer->street);
        $this->assertEquals(-8.0631, (float) $customer->latitude);

        // Solicitação nova: o endereço salvo aparece resumido e o ponto já vai junto
        $this->asCustomer()->get(route('app.service_requests.create'))->assertOk()->assertSee('Endereço do seu cadastro')->assertSee('-8.0631');

        // Endereço digitado sem ponto: o ponto antigo sai do cadastro
        $this->asCustomer()->post(route('app.profile.update'), ['name' => 'Cliente Solar'] + $this->recife(['number' => '200']))->assertSessionHasNoErrors();
        $this->assertNull($this->customer->fresh()->latitude);
    }

    public function test_professional_address_and_point_from_the_admin_become_the_default_travel_origin()
    {
        $route = route('admin.professionals.update', $this->installer);
        $base = ['name' => $this->installer->name, 'email' => $this->installer->email, 'status' => 'active'];

        $this->actingAs($this->admin)->get(route('admin.professionals.edit', $this->installer))->assertOk()
            ->assertSee('Marcar no mapa')->assertSee('Digitar endereço')->assertDontSee('Minha localização');
        $this->actingAs($this->admin)->put($route, $base + $this->recife(['latitude' => '-8.05', 'longitude' => '-34.90']))->assertSessionHasNoErrors();

        $installer = $this->installer->fresh();
        $this->assertSame('120', $installer->address_number);
        $this->assertEquals(-8.05, (float) $installer->latitude);

        // Agenda do instalador: começa calculando a partir do endereço dele
        $this->actingAs($installer)->get(route('app.visits.index'))->assertOk()->assertSee('source\u0022:\u0022home', false);

        $this->actingAs($this->admin)->put($route, $base + $this->recife(['latitude' => '200', 'longitude' => '0']))->assertSessionHasErrors('latitude');
    }

    public function test_business_address_is_structured_with_a_point_and_admin_can_look_up_a_point()
    {
        $this->actingAs($this->admin)->post(route('admin.settings.update'), [
            'customer_booking_days' => 30, 'customer_date_range' => 0,
        ] + $this->recife(['latitude' => '-8.06', 'longitude' => '-34.88']))->assertSessionHasNoErrors();

        $business = Business::findOrFail($this->solar->id);
        $this->assertSame('Rua do Bom Jesus, 120, Recife, Recife/PE', $business->address);
        $this->assertSame('PE', $business->state);
        $this->assertEquals(-8.06, (float) $business->latitude);
        $this->actingAs($this->admin)->get(route('admin.settings.index'))->assertOk()->assertSee('Endereço da empresa');

        // Instalador sem endereço próprio: não parte da sede; avisa que não há ponto de partida
        $this->actingAs($this->otherInstaller)->get(route('app.visits.index'))->assertSee('Você ainda não tem um ponto de partida')->assertDontSee('source\u0022:\u0022company', false);

        Http::fake(['nominatim.openstreetmap.org/reverse*' => Http::response(['address' => [
            'road' => 'Rua da Aurora', 'suburb' => 'Boa Vista', 'city' => 'Recife', 'ISO3166-2-lvl4' => 'BR-PE', 'country_code' => 'br',
        ]])]);
        $this->actingAs($this->admin)->getJson(route('admin.address_from_point') . '?lat=-8.06&lng=-34.88')
            ->assertOk()->assertJsonPath('address.street', 'Rua da Aurora');
    }
}
