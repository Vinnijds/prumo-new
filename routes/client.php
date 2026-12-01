<?php

use App\Http\Controllers\Auth\PhoneVerificationController;
use App\Http\Controllers\Auth\ProfessionalApplicationController;
use App\Http\Controllers\Client\CustomerHomeController;
use App\Http\Controllers\Client\ProfileController;
use App\Http\Controllers\Client\ServiceRequestController;
use App\Http\Controllers\Installer\InstallerScheduleController;
use App\Http\Controllers\Installer\InstallerVisitController;
use App\Http\Controllers\Installer\OpenRequestController;
use App\Http\Controllers\Installer\TravelController;
use App\Http\Controllers\ServiceRequestMessageController;
use Illuminate\Support\Facades\Route;

/*
| App do cliente e do instalador (prefixo /app, nomes app.*).
| O instalador usa uma sessão própria: tudo dele fica sob /app/profissional ou /app/visitas (Portal::sessionArea).
*/

// Login do cliente (telefone + PIN) e do instalador (e-mail e senha)
Route::get('/login', [PhoneVerificationController::class, 'login'])->name('login');
Route::post('/login', [PhoneVerificationController::class, 'sendCode'])->name('send_code');
// Verificação em 2 etapas: tela e validação do código (só funcionam com OTP_ENABLED=true)
Route::get('/verificar', [PhoneVerificationController::class, 'verifyPage'])->name('verify.page');
Route::post('/verificar', [PhoneVerificationController::class, 'verifyCode'])->name('verify.code')->middleware('throttle:10,1');
Route::get('/login/profissional', [PhoneVerificationController::class, 'professionalLoginPage'])->name('professional.login.page');
Route::post('/login/profissional', [PhoneVerificationController::class, 'professionalLogin'])->middleware('throttle:10,1')->name('professional.login');
// Pedido de cadastro do instalador (fica pendente até o admin aprovar)
Route::get('/cadastro/profissional', [ProfessionalApplicationController::class, 'create'])->name('professional.apply');
Route::post('/cadastro/profissional', [ProfessionalApplicationController::class, 'store'])->middleware('throttle:5,1')->name('professional.apply.store');

Route::middleware('auth')->group(function () {
    // Cliente: início, perfil, solicitar visita e acompanhar as solicitações
    Route::middleware('is_customer')->group(function () {
        Route::get('/home', [CustomerHomeController::class, 'index'])->name('home');
        Route::get('/perfil', [ProfileController::class, 'index'])->name('profile');
        Route::get('/perfil/editar', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::post('/perfil/editar', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/perfil/modo-escuro', \App\Http\Controllers\DarkModeController::class)->name('dark_mode');

        Route::get('/solicitar', [ServiceRequestController::class, 'create'])->name('service_requests.create');
        Route::get('/solicitar/horarios', [ServiceRequestController::class, 'availability'])->middleware('throttle:30,1')->name('service_requests.availability');
        // Endereço a partir do ponto marcado (localização atual ou mapa): pré-preenche o formulário
        Route::get('/solicitar/endereco-do-ponto', \App\Http\Controllers\AddressFromPointController::class)->middleware('throttle:10,1')->name('service_requests.address_from_point');
        Route::post('/solicitar', [ServiceRequestController::class, 'store'])->middleware('throttle:10,1')->name('service_requests.store');
        Route::get('/solicitacoes', [ServiceRequestController::class, 'index'])->name('service_requests.index');
        Route::get('/solicitacoes/{serviceRequest}', [ServiceRequestController::class, 'show'])->name('service_requests.show');
        Route::get('/anexos/{attachment}', [ServiceRequestMessageController::class, 'attachment'])->whereNumber('attachment')->name('service_requests.attachment');
        Route::post('/solicitacoes/{serviceRequest}/cancelar', [ServiceRequestController::class, 'cancel'])->middleware('throttle:10,1')->name('service_requests.cancel');
    });

    // Instalador: agenda e execução das visitas atribuídas a ele
    Route::middleware('is_professional')->group(function () {
        Route::get('/profissional', fn () => redirect()->route('app.visits.index'))->name('professional.home');
        Route::put('/profissional/modo-escuro', \App\Http\Controllers\DarkModeController::class)->name('professional.dark_mode');
        Route::post('/profissional/foto', [\App\Http\Controllers\AvatarController::class, 'update'])->middleware('throttle:10,1')->name('professional.avatar.update');
        Route::delete('/profissional/foto', [\App\Http\Controllers\AvatarController::class, 'destroy'])->name('professional.avatar.destroy');

        Route::get('/visitas', [InstallerVisitController::class, 'index'])->name('visits.index');
        Route::get('/visitas/{visit}', [InstallerVisitController::class, 'show'])->name('visits.show');
        Route::post('/visitas/{visit}/iniciar', [InstallerVisitController::class, 'start'])->name('visits.start');
        Route::post('/visitas/{visit}/cheguei', [InstallerVisitController::class, 'arrive'])->name('visits.arrive');
        Route::post('/visitas/{visit}/concluir', [InstallerVisitController::class, 'complete'])->name('visits.complete');
        Route::post('/visitas/{visit}/ausente', [InstallerVisitController::class, 'noShow'])->name('visits.no_show');
        Route::post('/visitas/{visit}/previsao', [InstallerVisitController::class, 'forecast'])->name('visits.forecast');
        Route::get('/visitas/{visit}/deslocamento', [TravelController::class, 'estimate'])->middleware('throttle:30,1')->name('travel.estimate');
        Route::get('/profissional/perfil', [TravelController::class, 'profile'])->name('professional.profile');
        Route::put('/profissional/exibicao-deslocamento', [TravelController::class, 'updateDisplay'])->name('travel.display');
        Route::put('/profissional/veiculo', [TravelController::class, 'updateVehicle'])->name('travel.vehicle');
        // Serviços sem instalador e pedidos de atribuição
        Route::get('/profissional/servicos', [OpenRequestController::class, 'index'])->name('open_requests.index');
        Route::post('/profissional/servicos/{serviceRequest}/interesse', [OpenRequestController::class, 'store'])->middleware('throttle:20,1')->name('open_requests.interest');
        Route::delete('/profissional/servicos/{serviceRequest}/interesse', [OpenRequestController::class, 'destroy'])->name('open_requests.withdraw');
        // Serviço liberado para o instalador: ele marca (ou muda) o dia da visita
        Route::get('/profissional/servicos/{serviceRequest}/agendar', [InstallerScheduleController::class, 'create'])->name('installer_schedule.create');
        Route::get('/profissional/servicos/{serviceRequest}/agenda', [InstallerScheduleController::class, 'availability'])->name('installer_schedule.availability');
        Route::post('/profissional/servicos/{serviceRequest}/agendar', [InstallerScheduleController::class, 'store'])->middleware('throttle:20,1')->name('installer_schedule.store');
        Route::put('/visitas/{visit}/dia', [InstallerScheduleController::class, 'reschedule'])->name('installer_schedule.reschedule');
        Route::get('/profissional/servicos/{serviceRequest}/deslocamento', [TravelController::class, 'estimateRequest'])->middleware('throttle:30,1')->name('travel.estimate_request');
        // Todos os cartões da tela de uma vez (uma consulta ao provedor de rotas)
        Route::get('/profissional/deslocamentos', [TravelController::class, 'estimateAll'])->middleware('throttle:30,1')->name('travel.estimate_all');
        // Código de indicação e mensagens da equipe
        Route::post('/profissional/indicacao', [\App\Http\Controllers\ReferralCodeController::class, 'generate'])->name('professional.referral.generate');
        Route::delete('/profissional/indicacao', [\App\Http\Controllers\ReferralCodeController::class, 'revoke'])->name('professional.referral.revoke');
        Route::post('/profissional/solicitacoes/{serviceRequest}/mensagens', [ServiceRequestMessageController::class, 'store'])->middleware('throttle:30,1')->name('team_messages.store');
        Route::get('/profissional/anexos/{attachment}', [ServiceRequestMessageController::class, 'attachment'])->whereNumber('attachment')->name('team_attachments.show');
    });
});

// Sair do app: cliente e instalador, cada um na própria área de sessão (o /logout é do painel admin)
Route::post('/sair', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])->name('logout');
Route::post('/profissional/sair', [\App\Http\Controllers\Auth\AuthenticatedSessionController::class, 'destroy'])->name('professional.logout');
