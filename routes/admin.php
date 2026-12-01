<?php

use App\Http\Controllers\Admin\BrandingController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\ProfessionalApplicationController;
use App\Http\Controllers\Admin\ProfessionalController;
use App\Http\Controllers\Admin\ServiceAreaController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\ServiceRequestController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Admin\WorkdaysController;
use App\Http\Controllers\ServiceRequestMessageController;
use Illuminate\Support\Facades\Route;

/*
| Painel do administrador (prefixo /admin, nomes admin.*). O grupo exige login de admin (bootstrap/app.php).
*/

// /admin: entrada do painel (sem login, o grupo leva para /login)
Route::get('/', fn () => redirect()->route('dashboard'))->name('home');

// Visão geral: calendário do mês com os serviços feitos e agendados
Route::get('/visao-geral', [OverviewController::class, 'index'])->name('overview');

// Solicitações: análise e decisões
Route::get('/solicitacoes', [ServiceRequestController::class, 'index'])->name('service_requests.index');
Route::get('/solicitacoes/{serviceRequest}', [ServiceRequestController::class, 'show'])->name('service_requests.show');
Route::post('/solicitacoes/{serviceRequest}/aceitar', [ServiceRequestController::class, 'accept'])->name('service_requests.accept');
Route::post('/solicitacoes/{serviceRequest}/recusar', [ServiceRequestController::class, 'reject'])->name('service_requests.reject');
Route::post('/solicitacoes/{serviceRequest}/cancelar', [ServiceRequestController::class, 'cancel'])->name('service_requests.cancel');
Route::post('/solicitacoes/{serviceRequest}/concluir', [ServiceRequestController::class, 'complete'])->name('service_requests.complete');
Route::post('/solicitacoes/{serviceRequest}/mensagens', [ServiceRequestMessageController::class, 'store'])->middleware('throttle:30,1')->name('service_requests.messages.store');
Route::get('/anexos/{attachment}', [ServiceRequestMessageController::class, 'attachment'])->whereNumber('attachment')->name('attachments.show');
// Liberação: o admin escolhe entre os instaladores que pediram; quem marca o dia é o instalador
Route::post('/solicitacoes/{serviceRequest}/liberar/{interest}', [ServiceRequestController::class, 'release'])->whereNumber('interest')->name('service_requests.release');
Route::post('/solicitacoes/{serviceRequest}/retirar-liberacao', [ServiceRequestController::class, 'revokeRelease'])->name('service_requests.revoke_release');

// Visitas: agenda e ações sobre cada visita
Route::get('/visitas', [VisitController::class, 'index'])->name('visits.index');
Route::post('/visitas/{visit}/cancelar', [VisitController::class, 'cancel'])->name('visits.cancel');
Route::post('/visitas/{visit}/situacao', [VisitController::class, 'status'])->name('visits.status');

// Cadastros: serviços, instaladores (e pedidos de cadastro), clientes, área de atendimento
Route::resource('services', ServiceController::class)->except(['show']);
Route::resource('profissionais', ProfessionalController::class)
    ->parameters(['profissionais' => 'professional'])
    ->names('professionals')
    ->except(['show']);
// Foto imprópria: o admin remove sem pedir ao instalador (ele pode cadastrar outra depois)
Route::delete('/profissionais/{professional}/foto', [ProfessionalController::class, 'destroyAvatar'])->name('professionals.avatar.destroy');
Route::post('/cadastros-profissionais/{application}/aprovar', [ProfessionalApplicationController::class, 'approve'])->whereNumber('application')->name('professional_applications.approve');
Route::post('/cadastros-profissionais/{application}/recusar', [ProfessionalApplicationController::class, 'reject'])->whereNumber('application')->name('professional_applications.reject');
Route::get('/clientes', [CustomerController::class, 'index'])->name('clientes.index');
Route::post('/clientes/{customer}/redefinir-pin', [CustomerController::class, 'resetPin'])->whereNumber('customer')->name('clientes.reset_pin');
Route::get('/area-de-atendimento', [ServiceAreaController::class, 'index'])->name('service_areas.index');
Route::post('/area-de-atendimento', [ServiceAreaController::class, 'store'])->name('service_areas.store');
Route::delete('/area-de-atendimento/{serviceArea}', [ServiceAreaController::class, 'destroy'])->name('service_areas.destroy');

// Código de indicação de instaladores, modo escuro e endereço a partir do ponto no mapa
Route::post('/indicacao', [\App\Http\Controllers\ReferralCodeController::class, 'generate'])->name('referral.generate');
Route::delete('/indicacao', [\App\Http\Controllers\ReferralCodeController::class, 'revoke'])->name('referral.revoke');
Route::put('/modo-escuro', \App\Http\Controllers\DarkModeController::class)->name('dark_mode');
Route::get('/endereco-do-ponto', \App\Http\Controllers\AddressFromPointController::class)->middleware('throttle:20,1')->name('address_from_point');

// Configurações: dias de trabalho, regras e contato, identidade visual
Route::get('/expediente', [WorkdaysController::class, 'edit'])->name('workdays.edit');
Route::put('/expediente', [WorkdaysController::class, 'update'])->name('workdays.update');
Route::get('/configuracoes', [SettingController::class, 'index'])->name('settings.index');
Route::post('/configuracoes', [SettingController::class, 'update'])->name('settings.update');
Route::get('/personalizacao', [BrandingController::class, 'edit'])->name('branding.edit');
Route::put('/personalizacao', [BrandingController::class, 'update'])->name('branding.update');
