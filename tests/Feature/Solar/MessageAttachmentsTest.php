<?php

namespace Tests\Feature\Solar;

use App\Models\User;
use App\Enums\ServiceRequestStatus;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRequestMessage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Fotos nas atualizações para o cliente: envio, limites, quem consegue abrir e a limpeza 5 dias após a conclusão.
 */
class MessageAttachmentsTest extends FieldServiceTestCase
{
    private $serviceRequest;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(ServiceRequestAttachment::DISK);
        [$this->serviceRequest] = $this->submitRequest();
        $this->accept($this->serviceRequest);
        $this->schedule($this->serviceRequest, $this->installer)->assertSessionHasNoErrors();
    }

    private function publish(array $files, string $visibility = 'customer', string $body = '')
    {
        return $this->actingAs($this->installer)->post(route('app.team_messages.store', $this->serviceRequest), [
            'visibility' => $visibility, 'body' => $body, 'attachments' => $files,
        ]);
    }

    private function photo(int $kb = 300): UploadedFile
    {
        return UploadedFile::fake()->create('telhado.jpg', $kb, 'image/jpeg');
    }

    public function test_installer_publishes_photos_and_the_customer_sees_them()
    {
        $this->publish([$this->photo(), $this->photo()], body: 'Painéis instalados')->assertSessionHasNoErrors();
        // Só a foto, sem texto: também vale
        $this->publish([$this->photo()])->assertSessionHasNoErrors();

        $files = ServiceRequestAttachment::withoutGlobalScopes()->orderBy('id')->get();
        $this->assertCount(3, $files);
        Storage::disk(ServiceRequestAttachment::DISK)->assertExists($files[0]->path);

        $this->asCustomer()->get(route('app.service_requests.show', $this->serviceRequest))->assertOk()
            ->assertSee(route('app.service_requests.attachment', $files[0]), false)->assertDontSee('<video', false);

        $this->asCustomer()->get(route('app.service_requests.attachment', $files[0]))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->actingAs($this->installer)->get(route('app.team_attachments.show', $files[1]))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.attachments.show', $files[1]))->assertOk();
    }

    public function test_videos_and_other_files_are_refused_and_limits_apply()
    {
        $this->publish([UploadedFile::fake()->create('instalacao.mp4', 2000, 'video/mp4')])->assertSessionHasErrors('attachments.0');
        $this->publish([UploadedFile::fake()->create('planilha.pdf', 10, 'application/pdf')])->assertSessionHasErrors('attachments.0');
        $this->publish([$this->photo(9 * 1024)])->assertSessionHasErrors('attachments.0');
        $this->publish(array_fill(0, 6, $this->photo(10)))->assertSessionHasErrors('attachments');
        $this->publish([$this->photo()], 'internal', 'Risco no telhado')->assertSessionHasErrors('attachments');
        $this->publish([])->assertSessionHasErrors('body');

        $this->assertSame(0, ServiceRequestAttachment::withoutGlobalScopes()->count());
    }

    public function test_other_people_cannot_open_the_photos()
    {
        $this->publish([$this->photo()]);
        $file = ServiceRequestAttachment::withoutGlobalScopes()->firstOrFail();

        $stranger = User::factory()->create(['role' => 'customer', 'business_id' => $this->solar->id, 'phone' => '11988887777']);
        $this->asCustomer($stranger)->get(route('app.service_requests.attachment', $file))->assertNotFound();
        $this->actingAs($this->otherInstaller)->get(route('app.team_attachments.show', $file))->assertNotFound();
    }

    public function test_photos_are_deleted_five_days_after_the_service_is_completed()
    {
        $this->publish([$this->photo()], body: 'Serviço pronto');
        [$open] = $this->submitRequest();
        $this->accept($open);
        $this->schedule($open, $this->otherInstaller, '2026-11-04')->assertSessionHasNoErrors();
        $this->actingAs($this->otherInstaller)->post(route('app.team_messages.store', $open), ['visibility' => 'customer', 'attachments' => [$this->photo()]]);

        [$done, $stillOpen] = ServiceRequestAttachment::withoutGlobalScopes()->orderBy('id')->get();
        $this->serviceRequest->forceFill(['status' => ServiceRequestStatus::Completed, 'closed_at' => now()->subDays(4)])->save();

        // 4 dias depois da conclusão: ainda fica
        $this->artisan('photos:prune')->assertSuccessful();
        $this->assertSame(2, ServiceRequestAttachment::withoutGlobalScopes()->count());

        // Mais de 5 dias: some a foto do concluído; a do serviço em aberto e o texto continuam
        $this->travel(2)->days();
        $this->artisan('photos:prune')->expectsOutput('Fotos apagadas: 1')->assertSuccessful();

        $this->assertModelMissing($done);
        Storage::disk(ServiceRequestAttachment::DISK)->assertMissing($done->path);
        $this->assertModelExists($stillOpen);
        Storage::disk(ServiceRequestAttachment::DISK)->assertExists($stillOpen->path);
        $this->assertTrue(ServiceRequestMessage::withoutGlobalScopes()->where('body', 'Serviço pronto')->exists());

        $this->assertTrue(collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->contains(fn ($event) => str_contains($event->command, 'photos:prune')));
    }
}
