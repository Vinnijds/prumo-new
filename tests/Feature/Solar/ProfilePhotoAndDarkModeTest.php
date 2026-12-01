<?php

namespace Tests\Feature\Solar;

use App\Models\Business;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Foto do instalador (ele mesmo cadastra, troca ou remove; o admin remove em caso de abuso)
 * e modo escuro individual (admin, profissional e cliente).
 */
class ProfilePhotoAndDarkModeTest extends FieldServiceTestCase
{
    private function upload($user, $file)
    {
        return $this->actingAs($user)->post(route('app.professional.avatar.update'), ['avatar' => $file]);
    }

    public function test_installer_adds_replaces_and_removes_own_photo()
    {
        Storage::fake('public');

        $this->upload($this->installer, UploadedFile::fake()->create('eu.png', 80, 'image/png'))->assertSessionHasNoErrors();
        $first = $this->installer->fresh()->avatar;
        Storage::disk('public')->assertExists($first);
        $this->actingAs($this->installer)->get(route('app.professional.profile'))->assertOk()->assertSee('Remover foto');

        // Trocar apaga a anterior
        $this->upload($this->installer, UploadedFile::fake()->create('nova.jpg', 80, 'image/jpeg'))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first);

        // Só imagem
        $this->upload($this->installer, UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'))->assertSessionHasErrors('avatar');

        $current = $this->installer->fresh()->avatar;
        $this->actingAs($this->installer)->delete(route('app.professional.avatar.destroy'))->assertSessionHasNoErrors();
        $this->assertNull($this->installer->fresh()->avatar);
        Storage::disk('public')->assertMissing($current);
    }

    public function test_photo_shows_for_admin_and_customer_and_admin_can_remove_it()
    {
        Storage::fake('public');
        $this->upload($this->installer, UploadedFile::fake()->create('eu.png', 80, 'image/png'));
        $url = $this->installer->fresh()->avatar_url;

        [$request] = $this->submitRequest();
        $this->accept($request);
        $this->schedule($request)->assertSessionHasNoErrors();

        $this->asCustomer()->get(route('app.service_requests.show', $request))->assertSee($url, false);
        $this->actingAs($this->admin)->get(route('admin.professionals.index'))->assertSee($url, false)->assertSee('Remover foto');

        // Admin de outra empresa do banco é desconectado e não mexe
        $other = Business::factory()->create(['slug' => 'outra']);
        $this->actingAs($this->staff('admin', $other))->delete(route('admin.professionals.avatar.destroy', $this->installer))->assertRedirect('/login');
        $this->assertNotNull($this->installer->fresh()->avatar);

        $this->actingAs($this->admin)->delete(route('admin.professionals.avatar.destroy', $this->installer))->assertSessionHasNoErrors();
        $this->assertNull($this->installer->fresh()->avatar);

        // Depois ele pode cadastrar outra
        $this->upload($this->installer, UploadedFile::fake()->create('outra.png', 80, 'image/png'))->assertSessionHasNoErrors();
        $this->assertNotNull($this->installer->fresh()->avatar);
    }

    public function test_dark_mode_is_saved_per_user_in_every_area()
    {
        $this->actingAs($this->admin)->put(route('admin.dark_mode'), ['dark_mode' => 1])->assertRedirect();
        $this->actingAs($this->installer)->put(route('app.professional.dark_mode'), ['dark_mode' => 1])->assertRedirect();
        $this->asCustomer()->put(route('app.dark_mode'), ['dark_mode' => 1])->assertRedirect();

        $this->assertTrue($this->admin->fresh()->dark_mode);
        $this->assertTrue($this->installer->fresh()->dark_mode);
        $this->assertTrue($this->customer->fresh()->dark_mode);
        $this->assertFalse($this->otherInstaller->fresh()->dark_mode);

        $this->actingAs($this->installer->fresh())->get(route('app.professional.profile'))->assertSee('class="dark"', false)->assertSee('Modo escuro');
        $this->actingAs($this->otherInstaller)->get(route('app.professional.profile'))->assertDontSee('class="dark"', false);
        $this->actingAs($this->admin->fresh())->get(route('dashboard'))->assertSee('class="dark"', false);
        // Admin: o botão fica em Configurações > Personalização, não no menu do topo
        $this->actingAs($this->admin->fresh())->get(route('admin.branding.edit'))->assertSee('Aparência do painel')->assertSee(route('admin.dark_mode'), false);
        $this->actingAs($this->admin->fresh())->get(route('dashboard'))->assertDontSee(route('admin.dark_mode'), false);

        $this->actingAs($this->installer)->put(route('app.professional.dark_mode'), ['dark_mode' => 0]);
        $this->assertFalse($this->installer->fresh()->dark_mode);
    }
}
