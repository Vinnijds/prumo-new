<?php

namespace Database\Seeders;

use App\Models\Business;
use App\Models\ProfessionalApplication;
use App\Models\Service;
use App\Models\Setting;
use App\Models\User;
use App\Models\ServiceLocation;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Models\ServiceRequestEvent;
use App\Models\ServiceRequestInterest;
use App\Models\ServiceRequestMessage;
use App\Models\Visit;
use App\Services\WorkCalendar;
use App\Support\Company;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Vitrine do sistema: solicitações e visitas em todas as situações, anotações,
 * atualizações com fotos, pedidos de cadastro e configurações, na empresa do sistema. Instalador de teste: Carlos.
 *
 *   php artisan db:seed --class=ShowcaseSeeder
 *
 * Pode rodar de novo: apaga os exemplos anteriores (descrição terminada em "(exemplo)") e recria
 * com datas relativas a hoje. Só roda em ambiente local, ou online com SEED_SHOWCASE=1
 * (docker/start.sh roda na subida do contêiner; tire a variável depois).
 */
class ShowcaseSeeder extends Seeder
{
    private const MARK = '(exemplo)';

    private Business $business;
    private User $admin;
    private User $carlos;
    private User $client;
    private array $services;
    private WorkCalendar $calendar;
    private CarbonImmutable $today;

    public function run(): void
    {
        // Online só com autorização explícita (SEED_SHOWCASE=1 no Render), para o site de testes
        if (!app()->environment('local', 'development', 'testing') && !env('SEED_SHOWCASE')) {
            $this->command?->warn('Exemplos não criados: fora do ambiente local é preciso SEED_SHOWCASE=1.');
            return;
        }

        $this->business = Company::business() ?? throw new RuntimeException('Empresa do sistema não definida (ver COMPANY_SLUG).');

        $this->admin = User::where('role', 'admin')->where('business_id', $this->business->id)->firstOrFail();
        $this->carlos = User::where('email', 'carlos@solnobre.com')->first()
            ?? User::professionals()->where('status', 'active')->orderBy('id')->firstOrFail();
        $this->client = User::customersOfCurrentBusiness()->where('phone', '11999990002')->first()
            ?? throw new RuntimeException('Cliente de teste 11999990002 não encontrado.');
        $this->services = [
            'install' => Service::where('name', 'like', 'Instala%')->first() ?? Service::firstOrFail(),
            'inspection' => Service::where('name', 'like', 'Vistoria%')->first() ?? Service::firstOrFail(),
            'maintenance' => Service::where('name', 'like', 'Manuten%')->first() ?? Service::firstOrFail(),
        ];
        $this->calendar = new WorkCalendar();
        $this->today = CarbonImmutable::today();

        $this->clean();
        $this->settings();
        $this->requests();
        $this->applications();

        $this->command?->info("Exemplos criados em {$this->business->name}. Instalador: {$this->carlos->email}; cliente: 11999990002.");
    }

    /** Remove os exemplos de uma execução anterior (fotos, solicitações e endereços). */
    private function clean(): void
    {
        $requests = ServiceRequest::where('description', 'like', '%' . self::MARK)->get();
        $messageIds = ServiceRequestMessage::whereIn('service_request_id', $requests->pluck('id'))->pluck('id');
        foreach (ServiceRequestAttachment::whereIn('service_request_message_id', $messageIds)->get() as $file) {
            Storage::disk(ServiceRequestAttachment::DISK)->delete($file->path);
        }

        $locationIds = $requests->pluck('service_location_id');
        ServiceRequest::whereIn('id', $requests->pluck('id'))->delete(); // visitas, histórico e mensagens vão junto
        ServiceLocation::whereIn('id', $locationIds)->delete();
        ProfessionalApplication::where('email', 'like', '%@exemplo.com')->delete();
    }

    private function settings(): void
    {
        Setting::put('customer_booking_days', 30, 'integer');
        Setting::put('customer_date_range', 1, 'boolean');
        $this->carlos->forceFill(['vehicle_km_per_liter' => 11.5, 'fuel_price_per_liter' => 6.29, 'travel_display' => 'both', 'referral_code' => 'CARLOS26'])->save();
        foreach (['install' => 'panel', 'inspection' => 'inspection', 'maintenance' => 'wrench'] as $service => $icon) {
            $this->services[$service]->forceFill(['icon' => $icon])->save();
        }
    }

    private function requests(): void
    {
        $joana = $this->customer('Joana Ribeiro', '81988880001');
        $marcos = $this->customer('Marcos Lima', '81988880002');
        $d = fn (int $days, string $time = '09:00') => $this->today->addDays($days)->setTimeFromTimeString($time);
        $next = fn (int $weekday, int $weeks = 0) => $this->today->next($weekday)->addWeeks($weeks);

        // 1. Pendente com horário sugerido
        $r = $this->request('inspection', 'pending', 'Quero saber se o telhado aguenta as placas.', $d(-1, '10:12'), ['preferred_from' => $next(CarbonImmutable::THURSDAY)->toDateString(), 'preferred_until' => $next(CarbonImmutable::THURSDAY)->toDateString()]);
        $this->event($r, 'requested', $this->client, $d(-1, '10:12'));

        // 2. Pendente com período sugerido
        $r = $this->request('maintenance', 'pending', 'Limpeza das placas e revisão do inversor.', $d(0, '08:40'), [
            'preferred_from' => $next(CarbonImmutable::MONDAY, 1)->toDateString(), 'preferred_until' => $next(CarbonImmutable::FRIDAY, 1)->toDateString(),
        ]);
        $this->event($r, 'requested', $this->client, $d(0, '08:40'));

        // 3. Pendente sem preferência (outro cliente)
        $r = $this->request('install', 'pending', 'Casa térrea, conta de luz de R$ 450.', $d(0, '11:05'), [], $joana, 'Joana Ribeiro');
        $this->event($r, 'requested', $joana, $d(0, '11:05'));

        // 4. Aceita, sem visita ainda, com anotação interna
        $r = $this->request('install', 'accepted', 'Galpão com telhado metálico.', $d(-3, '15:00'), ['decided_at' => $d(-2, '09:30')], $marcos, 'Marcos Lima');
        $this->event($r, 'requested', $marcos, $d(-3, '15:00'));
        $this->event($r, 'accepted', $this->admin, $d(-2, '09:30'));
        $this->message($r, 'internal', $this->admin, 'Cliente pediu orçamento antes de agendar. Carlos, consegue estimar o material?', $d(-2, '09:35'));
        $this->message($r, 'internal', $this->carlos, 'Pelas fotos do cliente, uns 12 painéis. Sugiro R$ 18.000 com instalação. Risco: telhado alto, precisa de andaime.', $d(-2, '14:10'));
        // Liberada para o Carlos, que ainda vai escolher o dia
        (new ServiceRequestInterest())->forceFill(['service_request_id' => $r->id, 'professional_id' => $this->carlos->id, 'status' => 'assigned'])->save();
        $this->event($r, 'released', $this->admin, $d(-2, '09:40'));

        // 5. Agendada (manutenção) com anotações e atualização com foto
        $start = $next(CarbonImmutable::THURSDAY)->setTime(9, 0);
        $r = $this->request('maintenance', 'scheduled', 'Inversor apitando à noite.', $d(-4, '09:00'), ['decided_at' => $d(-4, '11:00')]);
        $v = $this->visit($r, 'scheduled', $start, 240);
        $this->event($r, 'requested', $this->client, $d(-4, '09:00'));
        $this->event($r, 'accepted', $this->admin, $d(-4, '11:00'));
        $this->event($r, 'visit_scheduled', $this->admin, $d(-4, '11:05'), $v);
        $this->message($r, 'internal', $this->carlos, 'Dúvida: o cliente tem escada? Preciso levar a extensível?', $d(-3, '08:20'));
        $this->message($r, 'internal', $this->admin, 'Leve a sua, o cliente não tem.', $d(-3, '09:00'));
        $this->message($r, 'customer', $this->carlos, 'Separei as peças do inversor. Chego às 9h na quinta.', $d(-1, '17:00'), 1);

        // 6. Agendada: vistoria de vários dias atrás? Não: vistoria simples na outra semana
        $r = $this->request('inspection', 'scheduled', 'Avaliar sombra das árvores no telhado.', $d(-2, '16:00'), ['decided_at' => $d(-1, '09:00')], $joana, 'Joana Ribeiro');
        $v = $this->visit($r, 'scheduled', $next(CarbonImmutable::TUESDAY, 1)->setTime(13, 0), 120, 'inspection');
        $this->event($r, 'requested', $joana, $d(-2, '16:00'));
        $this->event($r, 'accepted', $this->admin, $d(-1, '09:00'));
        $this->event($r, 'visit_scheduled', $this->admin, $d(-1, '09:05'), $v);

        // 7. Em andamento hoje (ou no último dia útil)
        $workday = $this->lastWorkday();
        $r = $this->request('maintenance', 'scheduled', 'Painel trincado depois da chuva de granizo.', $workday->subDays(2)->setTime(10, 0), ['decided_at' => $workday->subDays(1)->setTime(9, 0)]);
        $v = $this->visit($r, 'in_progress', $workday->setTime(9, 0), 240, 'service', ['started_at' => $workday->setTime(9, 10)]);
        $this->event($r, 'requested', $this->client, $workday->subDays(2)->setTime(10, 0));
        $this->event($r, 'accepted', $this->admin, $workday->subDays(1)->setTime(9, 0));
        $this->event($r, 'visit_scheduled', $this->admin, $workday->subDays(1)->setTime(9, 5), $v);
        $this->event($r, 'visit_started', $this->carlos, $workday->setTime(9, 10), $v);
        $this->message($r, 'customer', $this->carlos, 'Chegamos e já estamos trocando o painel. Previsão de terminar às 14h.', $workday->setTime(9, 20), 2);
        $this->message($r, 'internal', $this->carlos, 'O suporte de um painel está enferrujado. Troquei por conta, valor R$ 120.', $workday->setTime(10, 40));

        // 8. Concluída há 2 dias, com fotos (o cliente ainda vê)
        $doneAt = $this->today->subDays(2);
        $r = $this->request('inspection', 'completed', 'Vistoria antes de comprar o sistema.', $doneAt->subDays(3)->setTime(9, 0), ['decided_at' => $doneAt->subDays(2)->setTime(10, 0), 'closed_at' => $doneAt->setTime(11, 30)]);
        $v = $this->visit($r, 'completed', $doneAt->setTime(9, 0), 120, 'inspection', ['started_at' => $doneAt->setTime(9, 5), 'finished_at' => $doneAt->setTime(11, 30), 'notes' => 'Telhado em bom estado.']);
        $this->event($r, 'requested', $this->client, $doneAt->subDays(3)->setTime(9, 0));
        $this->event($r, 'accepted', $this->admin, $doneAt->subDays(2)->setTime(10, 0));
        $this->event($r, 'visit_scheduled', $this->admin, $doneAt->subDays(2)->setTime(10, 5), $v);
        $this->event($r, 'visit_started', $this->carlos, $doneAt->setTime(9, 5), $v);
        $this->event($r, 'visit_completed', $this->carlos, $doneAt->setTime(11, 30), $v);
        $this->event($r, 'completed', $this->carlos, $doneAt->setTime(11, 30));
        $this->message($r, 'customer', $this->carlos, 'Vistoria concluída: o telhado aguenta até 16 painéis. Seguem as fotos.', $doneAt->setTime(11, 35), 3);

        // 9. Concluída há 10 dias (as fotos vencem: rode photos:prune para ver sumirem)
        $oldAt = $this->today->subDays(10);
        $r = $this->request('install', 'completed', 'Instalação de 8 painéis.', $oldAt->subDays(6)->setTime(9, 0), ['decided_at' => $oldAt->subDays(5)->setTime(9, 0), 'closed_at' => $oldAt->setTime(16, 0)]);
        $v = $this->visit($r, 'completed', $oldAt->subDay()->setTime(9, 0), 960, 'service', ['started_at' => $oldAt->subDay()->setTime(9, 0), 'finished_at' => $oldAt->setTime(16, 0)], 2);
        $this->event($r, 'requested', $this->client, $oldAt->subDays(6)->setTime(9, 0));
        $this->event($r, 'accepted', $this->admin, $oldAt->subDays(5)->setTime(9, 0));
        $this->event($r, 'visit_scheduled', $this->admin, $oldAt->subDays(5)->setTime(9, 5), $v);
        $this->event($r, 'visit_completed', $this->carlos, $oldAt->setTime(16, 0), $v);
        $this->event($r, 'completed', $this->carlos, $oldAt->setTime(16, 0));
        $this->message($r, 'customer', $this->carlos, 'Sistema instalado e funcionando. Bom proveito!', $oldAt->setTime(16, 10), 1);

        // 10. Recusada
        $r = $this->request('install', 'rejected', 'Quero instalar em Petrolina.', $d(-5, '13:00'), ['decided_at' => $d(-5, '15:00'), 'closed_at' => $d(-5, '15:00'), 'rejection_reason' => 'Ainda não atendemos o sertão. Avisaremos quando começarmos.']);
        $this->event($r, 'requested', $this->client, $d(-5, '13:00'));
        $this->event($r, 'rejected', $this->admin, $d(-5, '15:00'), null, 'Ainda não atendemos o sertão. Avisaremos quando começarmos.');

        // 11. Cancelada pelo cliente (ainda pendente)
        $r = $this->request('maintenance', 'cancelled', 'Revisão anual.', $d(-6, '10:00'), ['closed_at' => $d(-6, '18:00'), 'cancellation_reason' => 'Cancelada pelo cliente. Resolvi com o síndico.']);
        $this->event($r, 'requested', $this->client, $d(-6, '10:00'));
        $this->event($r, 'cancelled', $this->client, $d(-6, '18:00'), null, 'Cancelada pelo cliente. Resolvi com o síndico.');

        // 12. Cancelada pela empresa com visita agendada (visita cancelada)
        $r = $this->request('inspection', 'cancelled', 'Vistoria para ampliação.', $d(-8, '09:00'), ['decided_at' => $d(-8, '10:00'), 'closed_at' => $d(-7, '09:00'), 'cancellation_reason' => 'Cliente não respondeu às ligações.'], $marcos, 'Marcos Lima');
        $v = $this->visit($r, 'cancelled', $d(-6, '13:00'), 120, 'inspection', ['cancellation_reason' => 'Cliente não respondeu às ligações.']);
        $this->event($r, 'requested', $marcos, $d(-8, '09:00'));
        $this->event($r, 'accepted', $this->admin, $d(-8, '10:00'));
        $this->event($r, 'visit_scheduled', $this->admin, $d(-8, '10:05'), $v);
        $this->event($r, 'visit_cancelled', $this->admin, $d(-7, '09:00'), $v, 'Cliente não respondeu às ligações.');
        $this->event($r, 'cancelled', $this->admin, $d(-7, '09:00'), null, 'Cliente não respondeu às ligações.');

        // 13. Cliente ausente: volta para "aceita", aguardando nova visita
        $missed = $this->lastWorkday($this->today->subDays(4));
        $r = $this->request('maintenance', 'accepted', 'Disjuntor desarmando.', $missed->subDays(2)->setTime(9, 0), ['decided_at' => $missed->subDays(2)->setTime(11, 0)]);
        $v = $this->visit($r, 'no_show', $missed->setTime(14, 0), 120, 'service', ['notes' => 'Ninguém em casa, portão fechado.']);
        $this->event($r, 'requested', $this->client, $missed->subDays(2)->setTime(9, 0));
        $this->event($r, 'accepted', $this->admin, $missed->subDays(2)->setTime(11, 0));
        $this->event($r, 'visit_scheduled', $this->admin, $missed->subDays(2)->setTime(11, 5), $v);
        $this->event($r, 'visit_no_show', $this->carlos, $missed->setTime(14, 20), $v, 'Ninguém em casa, portão fechado.');
        $this->event($r, 'awaiting_schedule', null, $missed->setTime(14, 20));

        // 14. Aceita com vistoria concluída: o admin vê "Encerrar como concluída"
        $inspected = $this->lastWorkday($this->today->subDays(6));
        $r = $this->request('install', 'accepted', 'Vistoria feita, aguardando decisão do cliente.', $inspected->subDays(2)->setTime(9, 0), ['decided_at' => $inspected->subDays(1)->setTime(9, 0)], $joana, 'Joana Ribeiro');
        $v = $this->visit($r, 'completed', $inspected->setTime(9, 0), 120, 'inspection', ['started_at' => $inspected->setTime(9, 0), 'finished_at' => $inspected->setTime(10, 50)]);
        $this->event($r, 'requested', $joana, $inspected->subDays(2)->setTime(9, 0));
        $this->event($r, 'accepted', $this->admin, $inspected->subDays(1)->setTime(9, 0));
        $this->event($r, 'visit_scheduled', $this->admin, $inspected->subDays(1)->setTime(9, 5), $v);
        $this->event($r, 'visit_completed', $this->carlos, $inspected->setTime(10, 50), $v);

        // 15. Conclusão sinalizada pelo Carlos, aguardando a conferência do admin (o cliente ainda vê "Visita agendada")
        $finished = $this->lastWorkday($this->today->subDay());
        $r = $this->request('maintenance', 'scheduled', 'Troca do disjuntor do inversor.', $finished->subDays(3)->setTime(9, 0), ['decided_at' => $finished->subDays(2)->setTime(9, 0)]);
        $v = $this->visit($r, 'completed', $finished, 240, 'service', ['started_at' => $finished->setTime(8, 10), 'finished_at' => $finished->setTime(11, 40)]);
        $this->event($r, 'requested', $this->client, $finished->subDays(3)->setTime(9, 0));
        $this->event($r, 'accepted', $this->admin, $finished->subDays(2)->setTime(9, 0));
        $this->event($r, 'visit_scheduled', $this->admin, $finished->subDays(2)->setTime(9, 5), $v);
        $this->event($r, 'visit_started', $this->carlos, $finished->setTime(8, 10), $v);
        $this->event($r, 'visit_completed', $this->carlos, $finished->setTime(11, 40), $v);
        $this->message($r, 'customer', $this->carlos, 'Disjuntor trocado e sistema religado.', $finished->setTime(11, 45), 2);
        $this->message($r, 'internal', $this->carlos, 'Usei um disjuntor de 40A do estoque.', $finished->setTime(11, 50));

        // 16. Pedidos de atribuição: Carlos pediu a solicitação pendente da Joana (o admin decide ao agendar)
        $open = ServiceRequest::where('description', 'like', 'Casa térrea%')->latest('id')->first();
        if ($open) {
            (new ServiceRequestInterest())->forceFill(['service_request_id' => $open->id, 'professional_id' => $this->carlos->id, 'status' => 'pending'])->save();
        }
    }

    private function applications(): void
    {
        $base = ['password' => Hash::make('password'), 'business_id' => $this->business->id];
        foreach ([
            ['name' => 'Rafael Souza', 'email' => 'rafael@exemplo.com', 'phone' => '81977770001', 'message' => 'Trabalho com o Carlos desde março, sou eletricista.', 'status' => 'pending', 'referred_by' => $this->carlos->id],
            ['name' => 'Beatriz Santos', 'email' => 'beatriz@exemplo.com', 'phone' => '81977770002', 'message' => null, 'status' => 'pending'],
            ['name' => 'Lucas Ferreira', 'email' => 'lucas@exemplo.com', 'phone' => '81977770003', 'message' => 'Quero fazer parte da equipe.', 'status' => 'rejected', 'rejection_reason' => 'Não faz parte da equipe.', 'decided_by' => $this->admin->id, 'decided_at' => now()->subDay()],
        ] as $data) {
            (new ProfessionalApplication())->forceFill($data + $base)->save();
        }
    }

    private function customer(string $name, string $phone): User
    {
        $user = User::customersOfCurrentBusiness()->where('phone', $phone)->first();
        if (!$user) {
            $user = (new User())->forceFill([
                'name' => $name, 'phone' => $phone, 'email' => "{$phone}@cliente.local", 'password' => Hash::make('2580'),
                'pin_set_at' => now(), 'role' => 'customer', 'business_id' => $this->business->id,
            ]);
            $user->save();
        }

        return $user;
    }

    private function request(string $service, string $status, string $description, CarbonImmutable $createdAt, array $extra = [], ?User $customer = null, ?string $contact = null): ServiceRequest
    {
        static $places = [
            ['Rua da Aurora', '325', 'Boa Vista', 'Recife', '50050-000', -8.0598, -34.8803],
            ['Avenida Boa Viagem', '4200', 'Boa Viagem', 'Recife', '51021-000', -8.1132, -34.8919],
            ['Rua do Amparo', '120', 'Amparo', 'Olinda', '53020-190', -8.0134, -34.8519],
            ['Avenida Bernardo Vieira de Melo', '1800', 'Piedade', 'Jaboatão dos Guararapes', '54400-000', -8.1690, -34.9165],
            ['Rua Real da Torre', '700', 'Madalena', 'Recife', '50610-000', -8.0532, -34.9076],
            ['Estrada de Aldeia', 'km 12', 'Aldeia', 'Camaragibe', '54789-000', -7.9725, -35.0174],
        ];
        static $i = 0;
        [$street, $number, $district, $city, $cep, $lat, $lng] = $places[$i++ % count($places)];

        $location = (new ServiceLocation())->forceFill([
            'postal_code' => $cep, 'street' => $street, 'number' => $number, 'district' => $district, 'city' => $city,
            'state' => 'PE', 'latitude' => $lat, 'longitude' => $lng,
        ]);
        $location->save();

        $customer ??= $this->client;
        $request = (new ServiceRequest())->forceFill([
            'customer_id' => $customer->id, 'service_id' => $this->services[$service]->id, 'service_location_id' => $location->id,
            'status' => $status, 'description' => $description . ' ' . self::MARK,
            'contact_name' => $contact ?? $customer->name, 'contact_phone' => $customer->phone ?? '81999990000',
            'created_at' => $createdAt, 'updated_at' => $extra['closed_at'] ?? $extra['decided_at'] ?? $createdAt,
        ] + $extra);
        $request->save();

        return $request;
    }

    private function visit(ServiceRequest $request, string $status, CarbonImmutable $start, int $minutes, string $kind = 'service', array $extra = [], ?int $days = null): Visit
    {
        $visit = (new Visit())->forceFill([
            'service_request_id' => $request->id, 'professional_id' => $this->carlos->id, 'kind' => $kind,
            // Só dias: 8h ou mais vira dias inteiros; menos que isso, "menos de 1 dia"
            'starts_at' => $start->startOfDay(), 'ends_at' => $this->calendar->lastDay($start, $serviceDays = $days ?? intdiv($minutes, 480))->endOfDay(),
            'work_days' => max(1, $serviceDays), 'shares_day' => $serviceDays === 0, 'status' => $status,
        ] + $extra);
        $visit->save();
        // Toda visita vem de uma solicitação liberada para o instalador
        ServiceRequestInterest::firstOrCreate(['service_request_id' => $request->id, 'professional_id' => $this->carlos->id], ['status' => 'assigned']);

        return $visit;
    }

    private function event(ServiceRequest $request, string $type, ?User $actor, CarbonImmutable $at, ?Visit $visit = null, ?string $note = null): void
    {
        (new ServiceRequestEvent())->forceFill([
            'service_request_id' => $request->id, 'visit_id' => $visit?->id, 'actor_id' => $actor?->id,
            'type' => $type, 'note' => $note, 'created_at' => $at,
            'details' => $type === 'visit_scheduled' && $visit ? ['starts_at' => $visit->starts_at->toDateTimeString(), 'professional_id' => $visit->professional_id] : null,
        ])->save();
    }

    /** Mensagem com até $photos fotos geradas (PNG). */
    private function message(ServiceRequest $request, string $visibility, User $author, string $body, CarbonImmutable $at, int $photos = 0): void
    {
        $message = (new ServiceRequestMessage())->forceFill([
            'service_request_id' => $request->id, 'author_id' => $author->id, 'visibility' => $visibility, 'body' => $body, 'created_at' => $at,
        ]);
        $message->save();

        for ($n = 1; $n <= $photos; $n++) {
            $path = "solicitacoes/{$request->id}/exemplo-{$message->id}-{$n}.png";
            Storage::disk(ServiceRequestAttachment::DISK)->put($path, $png = $this->photo($request->id * 7 + $n));
            (new ServiceRequestAttachment())->forceFill([
                'service_request_message_id' => $message->id, 'path' => $path, 'original_name' => "foto-{$n}.png",
                'mime_type' => 'image/png', 'size' => strlen($png), 'created_at' => $at,
            ])->save();
        }
    }

    /** Último dia com expediente até a data (hoje, por padrão). */
    private function lastWorkday(?CarbonImmutable $from = null): CarbonImmutable
    {
        $day = ($from ?? $this->today)->startOfDay();
        for ($i = 0; $i < 7 && !$this->calendar->isWorkday($day); $i++) {
            $day = $day->subDay();
        }

        return $day;
    }

    /** PNG 480x320 de "céu e painéis" (sem depender da extensão GD). */
    private function photo(int $seed): string
    {
        [$w, $h] = [480, 320];
        $raw = '';
        for ($y = 0; $y < $h; $y++) {
            $raw .= "\0";
            for ($x = 0; $x < $w; $x++) {
                if ($y < $h * 0.45) { // céu
                    $pixel = [110 + intdiv($y, 3), 170 + intdiv($y, 4), 235];
                } elseif ((intdiv($x + $seed * 13, 60) + intdiv($y, 40)) % 2 === 0 && ($x % 60) > 3 && ($y % 40) > 3) { // painel
                    $pixel = [25, 45 + ($seed * 17) % 40, 95];
                } else { // estrutura / telhado
                    $pixel = [170, 90 + ($seed * 11) % 50, 60];
                }
                $raw .= chr($pixel[0]) . chr($pixel[1]) . chr($pixel[2]);
            }
        }

        $chunk = fn (string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));

        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0))
            . $chunk('IDAT', gzcompress($raw, 6))
            . $chunk('IEND', '');
    }
}
