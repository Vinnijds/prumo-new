<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\ServiceArea;
use App\Support\CalendarStyle;
use App\Support\Company;

/**
 * Site institucional da empresa (raiz do endereço): identidade, serviços oferecidos, área de atendimento,
 * contato e acesso ao app (cliente e instalador) e ao painel. Todo o conteúdo vem do cadastro da empresa
 * (Personalização, Configurações, Serviços e Área de atendimento): o site não tem textos próprios.
 */
class PublicSiteController extends Controller
{
    public function home()
    {
        $business = Company::business();
        abort_unless($business, 503, 'Empresa não configurada.');

        $services = Service::active()->orderBy('name')->get();
        $areas = ServiceArea::orderBy('state')->orderBy('city')->get();

        return view('site.home', [
            'business' => $business,
            'services' => $services,
            'icons' => CalendarStyle::icons(Service::all()), // mesmos símbolos do calendário de visitas
            'areas' => $areas,
            'adminLoginUrl' => config('app.admin_url') . '/login',
        ]);
    }
}
